<?php

declare(strict_types=1);

namespace App\Tests\Unit\Infrastructure\ApiPlatform\Processor;

use ApiPlatform\Metadata\Query;
use App\Application\Product\DTO\ProductResponse;
use App\Application\Product\Query\ListProductsQuery;
use App\Application\Shared\Bus\QueryBusInterface;
use App\Application\Shared\DTO\PagedResponse;
use App\Infrastructure\ApiPlatform\Input\ProductSearchCriteria;
use App\Infrastructure\ApiPlatform\Processor\ProductSearchProcessor;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ProductSearchProcessorTest extends TestCase
{
    public function testMapsCriteriaToTheExistingProductQuery(): void
    {
        $criteria = new ProductSearchCriteria();
        $criteria->search = 'keyboard';
        $criteria->stockLevel = 'low_stock';
        $criteria->createdFrom = '2026-01-01';
        $criteria->createdTo = '2026-01-31';
        $criteria->priceMin = 100;
        $criteria->priceMax = 500;
        $criteria->page = 2;
        $criteria->itemsPerPage = 25;

        $queryBus = $this->createMock(QueryBusInterface::class);
        $queryBus->expects(self::once())
            ->method('ask')
            ->with(self::callback(static function (ListProductsQuery $query): bool {
                return 2 === $query->page
                    && 25 === $query->size
                    && 'keyboard' === $query->search
                    && 'low' === $query->stockLevel
                    && '2026-01-01 00:00:00' === $query->createdFrom?->format('Y-m-d H:i:s')
                    && '2026-01-31 23:59:59' === $query->createdTo?->format('Y-m-d H:i:s')
                    && 100 === $query->priceMin
                    && 500 === $query->priceMax;
            }))
            ->willReturn(new PagedResponse([
                new ProductResponse(1, 'KEY-001', 'Keyboard', null, 499, 'USD', 3, null, '2026-01-01T00:00:00+00:00'),
            ], 2, 25, 26, 2));

        $result = (new ProductSearchProcessor($queryBus))->process($criteria, new Query());

        self::assertSame(26.0, $result->getTotalItems());
        self::assertSame(1, $result->count());
    }

    #[DataProvider('filterMappingProvider')]
    public function testNormalizesEveryAcceptedStockFilter(?string $stockLevel, ?string $stockStatus, ?string $expectedLevel, ?string $expectedStatus): void
    {
        $criteria = new ProductSearchCriteria();
        $criteria->stockLevel = $stockLevel;
        $criteria->stockStatus = $stockStatus;

        $queryBus = $this->createMock(QueryBusInterface::class);
        $queryBus->expects(self::once())
            ->method('ask')
            ->with(self::callback(static fn (ListProductsQuery $query): bool => $expectedLevel === $query->stockLevel && $expectedStatus === $query->stockStatus))
            ->willReturn(new PagedResponse([], 1, 20, 0, 0));

        (new ProductSearchProcessor($queryBus))->process($criteria, new Query());
    }

    /** @return iterable<string, array{?string, ?string, ?string, ?string}> */
    public static function filterMappingProvider(): iterable
    {
        yield 'in stock level' => ['in_stock', null, 'in', null];
        yield 'low stock level' => ['low_stock', null, 'low', null];
        yield 'out of stock level' => ['out_of_stock', null, 'out', null];
        yield 'in stock status' => [null, 'in_stock', null, 'positive'];
        yield 'out of stock status' => [null, 'out_of_stock', null, 'zero'];
    }
}
