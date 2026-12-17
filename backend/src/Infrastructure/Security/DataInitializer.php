<?php

declare(strict_types=1);

namespace App\Infrastructure\Security;

use App\Application\Auth\Security\PasswordHasherInterface;
use App\Domain\Auth\Entity\Permission;
use App\Domain\Auth\Entity\Role;
use App\Domain\Auth\Entity\User;
use App\Domain\Customer\Entity\Customer;
use App\Domain\Customer\Repository\CustomerRepositoryInterface;
use App\Domain\Customer\ValueObject\Address;
use App\Domain\Customer\ValueObject\Email;
use App\Domain\Order\Entity\Order;
use App\Domain\Order\Repository\OrderRepositoryInterface;
use App\Domain\Product\Entity\Product;
use App\Domain\Product\Repository\ProductRepositoryInterface;
use App\Domain\Product\ValueObject\Sku;
use App\Domain\Shared\ValueObject\Currency;
use App\Domain\Shared\ValueObject\Money;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

#[AsCommand(name: 'app:seed', description: 'Seed initial data: roles, permissions, admin user and sample catalog data')]
class DataInitializer extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly PasswordHasherInterface $hasher,
        private readonly ProductRepositoryInterface $products,
        private readonly CustomerRepositoryInterface $customers,
        private readonly OrderRepositoryInterface $orders,
        #[Autowire('%kernel.environment%')]
        private readonly string $environment,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('force', 'f', InputOption::VALUE_NONE, 'Re-seed even if data already exists');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        if ('prod' === $this->environment) {
            $io->error('Demo data cannot be seeded in production.');

            return Command::FAILURE;
        }
        $force = $input->getOption('force');

        $io->title('Boilerplate DDD — Database Seeder');

        // ── Auth ──────────────────────────────────────────────────────────────
        $io->section('Roles & Permissions');

        $permDefs = [
            'users:read' => 'Read users',
            'users:write' => 'Write users',
            'users:delete' => 'Delete users',
            'roles:read' => 'Read roles',
            'roles:write' => 'Manage roles',
        ];

        $perms = [];
        foreach ($permDefs as $name => $desc) {
            $perm = $this->em->getRepository(Permission::class)->findOneBy(['name' => $name]);
            if (null === $perm) {
                $perm = new Permission();
                $perm->setName($name);
                $perm->setDescription($desc);
                $this->em->persist($perm);
                $io->writeln("  <fg=green>+</> Permission: $name");
            }
            $perms[$name] = $perm;
        }

        $this->em->flush();

        $adminRole = $this->em->getRepository(Role::class)->findOneBy(['name' => 'ADMIN']);
        if (null === $adminRole) {
            $adminRole = new Role();
            $adminRole->setName('ADMIN');
            $adminRole->setDescription('Administrator role with full access');
            $adminRole->setPermissions(array_values($perms));
            $this->em->persist($adminRole);
            $io->writeln('  <fg=green>+</> Role: ADMIN');
        }

        $userRole = $this->em->getRepository(Role::class)->findOneBy(['name' => 'USER']);
        if (null === $userRole) {
            $userRole = new Role();
            $userRole->setName('USER');
            $userRole->setDescription('Standard user role');
            $userRole->setPermissions([$perms['users:read']]);
            $this->em->persist($userRole);
            $io->writeln('  <fg=green>+</> Role: USER');
        }

        $this->em->flush();

        $io->section('Admin User');

        $adminEmail = 'admin@admin.com';
        $existingAdmin = $this->em->getRepository(User::class)->findOneBy(['email' => $adminEmail]);
        if (null === $existingAdmin || $force) {
            if (null === $existingAdmin) {
                $admin = new User();
                $admin->setEmail($adminEmail);
                $admin->setPasswordHash($this->hasher->hash($admin, 'admin123'));
                $admin->setFirstName('Admin');
                $admin->setLastName('User');
                $admin->setRoles([$adminRole]);
                $this->em->persist($admin);
                $io->writeln("  <fg=green>+</> $adminEmail / admin123");
            } else {
                $io->writeln('  <fg=yellow>~</> Admin already exists (use --force to reset password)');
            }
        }

        $this->em->flush();

        // ── Products ──────────────────────────────────────────────────────────
        $io->section('Products');

        $productDefs = [
            // sku, name, description, priceMinorUnits, currency, initialStock
            ['TSH-0001', 'Classic T-Shirt', 'A plain cotton t-shirt.', 1999, 'USD', 42],
            ['MUG-0001', 'Ceramic Mug', 'Holds 350ml of your favorite drink.', 1299, 'USD', 30],
            ['CAP-0001', 'Baseball Cap', 'Adjustable, one size fits most.', 1599, 'USD', 4],
            ['NBK-0001', 'Ruled Notebook', 'A5, 96 pages.', 899, 'USD', 3],
            ['BPK-0001', 'Canvas Backpack', 'Fits a 15-inch laptop.', 4999, 'USD', 12],
            ['STK-0001', 'Sticker Pack', 'Set of 10 vinyl stickers.', 599, 'USD', 2],
        ];

        /** @var array<string, Product> $productBySku */
        $productBySku = [];
        foreach ($productDefs as [$skuValue, $name, $description, $priceMinorUnits, $currency, $stock]) {
            $sku = new Sku($skuValue);
            $existing = $this->products->findBySku($sku);
            if (null !== $existing) {
                $productBySku[$skuValue] = $existing;
                continue;
            }

            $product = Product::create($sku, $name, $description, Money::fromMinorUnits($priceMinorUnits, Currency::from($currency)), $stock);
            $this->products->save($product);
            $productBySku[$skuValue] = $product;
            $io->writeln("  <fg=green>+</> [$skuValue] $name ($stock in stock)");
        }

        // ── Customers ─────────────────────────────────────────────────────────
        $io->section('Customers');

        $customerDefs = [
            // name, email, street, city, postalCode, country
            ['Ada Lovelace', 'ada@example.com', '12 Regent St', 'London', 'W1B', 'UK'],
            ['Grace Hopper', 'grace@example.com', '1 Infinite Loop', 'Arlington', '22201', 'US'],
            ['Alan Turing', 'alan@example.com', null, null, null, null],
        ];

        /** @var array<string, Customer> $customerByEmail */
        $customerByEmail = [];
        foreach ($customerDefs as [$name, $emailValue, $street, $city, $postalCode, $country]) {
            $email = new Email($emailValue);
            $existing = $this->customers->findByEmail($email);
            if (null !== $existing) {
                $customerByEmail[$emailValue] = $existing;
                continue;
            }

            $address = null !== $street && null !== $city && null !== $postalCode && null !== $country
                ? new Address($street, $city, $postalCode, $country)
                : null;
            $customer = Customer::register($name, $email, $address);
            $this->customers->save($customer);
            $customerByEmail[$emailValue] = $customer;
            $io->writeln("  <fg=green>+</> $name <$emailValue>");
        }

        // ── Orders ────────────────────────────────────────────────────────────
        $io->section('Orders');

        if (0 === $this->em->getRepository(Order::class)->count([])) {
            $ada = $customerByEmail['ada@example.com'];
            $grace = $customerByEmail['grace@example.com'];

            // A placed order.
            $placed = Order::startDraft($ada->requireId(), $ada->getAddress());
            $tshirt = $productBySku['TSH-0001'];
            $mug = $productBySku['MUG-0001'];
            $placed->addLine($tshirt->requireId(), $tshirt->getSku(), $tshirt->getName(), $tshirt->getPrice(), 2);
            $placed->addLine($mug->requireId(), $mug->getSku(), $mug->getName(), $mug->getPrice(), 1);
            $this->orders->save($placed);
            $tshirt->reserveStock(2, 'order_placed');
            $mug->reserveStock(1, 'order_placed');
            $this->products->save($tshirt);
            $this->products->save($mug);
            $placed->place();
            $this->orders->save($placed);
            $io->writeln("  <fg=green>+</> Order #{$placed->getId()} for {$ada->getName()} — placed");

            // A draft order (not placed yet).
            $draft = Order::startDraft($grace->requireId(), $grace->getAddress());
            $backpack = $productBySku['BPK-0001'];
            $draft->addLine($backpack->requireId(), $backpack->getSku(), $backpack->getName(), $backpack->getPrice(), 1);
            $this->orders->save($draft);
            $io->writeln("  <fg=green>+</> Order #{$draft->getId()} for {$grace->getName()} — draft");

            // A cancelled order.
            $cancelled = Order::startDraft($grace->requireId(), $grace->getAddress());
            $cap = $productBySku['CAP-0001'];
            $cancelled->addLine($cap->requireId(), $cap->getSku(), $cap->getName(), $cap->getPrice(), 1);
            $cancelled->cancel();
            $this->orders->save($cancelled);
            $io->writeln("  <fg=green>+</> Order #{$cancelled->getId()} for {$grace->getName()} — cancelled");
        } else {
            $io->writeln('  <fg=yellow>~</> Orders already exist, skipping');
        }

        $io->success([
            'Seed complete.',
            'Admin: admin@admin.com / admin123',
            'Roles: ADMIN (full), USER (read-only)',
            'Permissions: users:read, users:write, users:delete, roles:read, roles:write',
            'Sample Products, Customers and Orders created for the DDD/CQRS reference contexts.',
        ]);

        return Command::SUCCESS;
    }
}
