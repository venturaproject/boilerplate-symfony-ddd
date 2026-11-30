# SOLID y DTOs en el backend

Este documento usa clases reales de `backend/` como referencia para mantener una arquitectura DDD, Clean Architecture y Hexagonal.

## Capas y dirección de dependencias

```text
Infrastructure  ->  Application  ->  Domain
```

- **Domain** contiene entidades, value objects, eventos y contratos de repositorio del negocio.
- **Application** contiene casos de uso, comandos, consultas, DTOs de respuesta y puertos para servicios externos.
- **Infrastructure** contiene HTTP, API Platform, Doctrine, Messenger, almacenamiento y las implementaciones de puertos.

La configuración de [Deptrac](../backend/deptrac.yaml) protege esta dirección. Se ejecuta con:

```bash
docker compose -f compose.dev.yml exec -T backend \
  vendor/bin/deptrac analyse --config-file=deptrac.yaml --no-progress --report-uncovered
```

Deptrac clasifica `Domain`, `Application`, `Infrastructure`, las colecciones
Doctrine que siguen siendo una excepción explícita del dominio y los adaptadores
de framework/terceros. `Domain` no puede depender de Symfony, PSR ni Doctrine
ORM; `Application` tampoco puede depender del framework. El wiring de Messenger
se configura en `config/services.php`.

### Cómo leer esta guía

Para no confundir diseño deseado con comportamiento garantizado, cada apartado distingue entre:

- **Implementado:** comportamiento observable en el código actual.
- **Comprobado:** comportamiento cubierto por pruebas o herramientas ejecutadas en CI.
- **Recomendado:** mejora o garantía que el diseño debería incorporar, pero que no debe asumirse como existente hasta implementarla y probarla.

## SOLID

### S — Single Responsibility Principle

Una clase debe tener una responsabilidad bien definida. El handler coordina el caso de uso de stock; la entidad aplica las reglas de negocio, el repositorio persiste y el DTO transporta los datos de salida. La serialización a JSON corresponde al adaptador HTTP.

`backend/src/Application/Product/Command/AdjustStockHandler.php`:

```php
final class AdjustStockHandler
{
    public function __construct(private readonly ProductRepositoryInterface $products)
    {
    }

    public function handle(AdjustStockCommand $cmd): ProductResponse
    {
        if (0 === $cmd->delta) {
            throw new InvalidArgumentException('Stock adjustment delta cannot be zero');
        }

        $product = $this->products->findById($cmd->id) ?? throw new ProductNotFoundException();

        if ($cmd->delta > 0) {
            $product->restock($cmd->delta, $cmd->reason);
        } else {
            $product->reserveStock(-$cmd->delta, $cmd->reason);
        }

        $this->products->save($product);

        return ProductResponse::from($product);
    }
}
```

No contiene SQL, `Request`, `JsonResponse` ni detalles de Doctrine.

#### Estado actual, semántica y concurrencia

**Implementado:** el handler rechaza expresamente `delta = 0` antes de llegar al agregado.

```php
if (0 === $cmd->delta) {
    throw new InvalidArgumentException('Stock adjustment delta cannot be zero');
}
```

**Comprobado:** `AdjustStockHandlerTest` cubre el rechazo de un delta nulo.

El nombre `reserveStock()` debe representar la semántica real: una reserva para un pedido, una venta que descuenta stock y una liberación de una reserva pueden ser operaciones de negocio distintas. Si el ajuste negativo representa una venta, un nombre como `decreaseStockForSale()` expresa mejor la intención; si representa una reserva, el agregado debe modelar el ciclo posterior de confirmación o liberación.

**Implementado:** el handler actual usa `findById()`. Por tanto, esta guía no afirma que el ajuste esté protegido frente a actualizaciones perdidas.

**Recomendado:** para una operación de stock concurrente, usar el método de bloqueo ya presente en el puerto dentro de una transacción, o añadir control de concurrencia optimista mediante versión:

```php
interface ProductRepositoryInterface
{
    /**
     * Returns the aggregate under a write lock inside the active transaction.
     */
    public function findByIdForUpdate(int $id): ?Product;
}
```

La garantía solo existe cuando el caso de uso se ejecuta dentro de una transacción y utiliza ese método —o una versión optimista—. Debe comprobarse con un test de concurrencia o de integración; no se deduce de las capas ni de que la interfaz declare el método.

### O — Open/Closed Principle

Se pueden añadir comportamientos mediante nuevas implementaciones sin modificar los consumidores del contrato.

`backend/src/Application/Shared/Event/DomainEventPublisherInterface.php`:

```php
interface DomainEventPublisherInterface
{
    public function publish(DomainEvent $event): void;
}
```

**Implementado:** la implementación actual registra eventos en la tabla de outbox:

```php
final class OutboxPublisher implements DomainEventPublisherInterface
{
    public function publish(DomainEvent $event): void
    {
        $this->connection->insert('outbox_events', [
            'event_type' => $event::class,
            // payload, contexto y fecha...
        ]);
    }
}
```

Kafka o RabbitMQ no deben sustituir directamente al outbox si se necesita persistencia atómica entre el cambio de dominio y el registro del evento. El broker es un posible **destino del proceso de entrega del outbox**: ese proceso lee los eventos persistidos, los publica y registra/reintenta el resultado.

**Recomendado:** documentar y probar que la escritura del agregado y del registro de outbox comparten la misma transacción; además, hacer idempotente el consumidor del broker. Un publicador falso para pruebas sí puede implementar el puerto cuando la prueba no requiera esas garantías de entrega.

### L — Liskov Substitution Principle

Una implementación debe poder sustituir al contrato sin cambiar el comportamiento esperado por sus consumidores.

`backend/src/Application/Shared/Mail/MailerInterface.php` define el puerto:

```php
interface MailerInterface
{
    public function send(
        string $to,
        string $subject,
        string $template,
        array $context = [],
        array $attachments = [],
    ): void;
}
```

`backend/src/Infrastructure/Mail/SymfonyMailer.php` lo implementa usando Symfony Mailer:

```php
final class SymfonyMailer implements MailerInterface
{
    public function send(
        string $to,
        string $subject,
        string $template,
        array $context = [],
        array $attachments = [],
    ): void {
        // Construye y envía un TemplatedEmail.
    }
}
```

Se puede sustituir por un adaptador SES, Mailgun o un fake de tests respetando exactamente ese contrato.

### I — Interface Segregation Principle

Los contratos deben ser pequeños y centrados en la necesidad concreta del consumidor.

`backend/src/Application/Shared/Storage/FileStorageInterface.php` no expone un supuesto gestor de archivos gigante:

```php
interface FileStorageInterface
{
    public function store(string $directory, string $filename, string $temporaryPath): void;

    public function delete(string $directory, string $filename): void;
}
```

Los casos de uso que almacenan imágenes solo dependen de esas dos operaciones. No quedan acoplados a APIs de listado, URLs públicas o detalles de disco local.

### D — Dependency Inversion Principle

Los casos de uso dependen de abstracciones propias, no de Doctrine, Symfony o proveedores concretos.

`backend/src/Application/Search/Query/GlobalSearchHandler.php`:

```php
final class GlobalSearchHandler
{
    public function __construct(
        private readonly GlobalSearchReadModelInterface $search,
    ) {
    }
}
```

El puerto vive en Application:

```php
interface GlobalSearchReadModelInterface
{
    public function search(string $term): GlobalSearchResponse;
}
```

Doctrine queda aislado en el adaptador de infraestructura:

```php
final class DoctrineGlobalSearchReadModel implements GlobalSearchReadModelInterface
{
    public function __construct(private readonly EntityManagerInterface $entityManager)
    {
    }
}
```

Por tanto, se puede reemplazar Doctrine por Elasticsearch, una API o una implementación de pruebas sin cambiar `GlobalSearchHandler`.

## DTOs: referencia de uso correcto

Un DTO transporta datos; no debe contener reglas de negocio ni detalles de persistencia. En este proyecto se distinguen tres tipos.

### 1. DTO HTTP de entrada: mutable y exclusivo de Infrastructure

Los DTOs que Symfony deserializa desde JSON viven en `Infrastructure/Http/Input`. Su mutabilidad es intencionada: el framework rellena sus propiedades.

`backend/src/Infrastructure/Http/Input/Product/AdjustStockInput.php`:

```php
final class AdjustStockInput
{
    public int $delta = 0;
    public string $reason = 'manual_adjustment';
}
```

El controlador adapta el DTO HTTP al comando de aplicación. También añade el ID de ruta, que no debe ser controlado por el cuerpo de la petición:

```php
public function adjustStock(
    int $id,
    #[MapRequestPayload] AdjustStockInput $input,
): JsonResponse {
    return $this->json($this->commandBus->dispatch(new AdjustStockCommand(
        id: $id,
        delta: $input->delta,
        reason: $input->reason,
    )));
}
```

La validación HTTP se mantiene en infraestructura, por ejemplo en `backend/config/validator/auth_command.yaml`, sin importar Symfony Validator dentro de Application.

### 2. Comando o consulta de Application: inmutable

Los comandos describen la intención de un caso de uso y son inmutables para evitar modificaciones después de su creación.

`backend/src/Application/Product/Command/AdjustStockCommand.php`:

```php
final readonly class AdjustStockCommand
{
    public function __construct(
        public int $id,
        public int $delta = 0,
        public string $reason = 'manual_adjustment',
    ) {
    }
}
```

Ventajas:

- el handler recibe una intención completa y estable;
- no hay mutaciones ocultas entre controlador, middleware y handler;
- los tests construyen el caso de uso explícitamente;
- los mensajes pueden encolarse sin riesgo de alteración posterior.

### 3. DTO de salida: inmutable y sin exponer la entidad

La API no devuelve directamente agregados de dominio ni entidades Doctrine. Devuelve una proyección de datos preparada para el consumidor.

`backend/src/Application/Product/DTO/ProductResponse.php` sigue este patrón:

```php
final readonly class ProductResponse
{
    public function __construct(
        public int $id,
        public string $sku,
        public string $name,
        public ?string $description,
        public int $priceAmountMinorUnits,
        public string $priceCurrency,
        public int $stockQuantity,
        // ...
    ) {
    }

    public static function from(Product $product): self
    {
        // Extrae solo los datos permitidos para la salida.
    }
}
```

Esto evita que la API dependa de getters internos, asociaciones Doctrine, campos sensibles o cambios accidentales de la entidad.

### Flujo recomendado

```text
JSON HTTP
  -> DTO Input de Infrastructure (mutable)
  -> Command/Query de Application (readonly)
  -> Handler
  -> Entidad y puertos de Domain/Application
  -> DTO Response (readonly)
  -> JSON HTTP
```

Ejemplo completo:

```text
PATCH /api/products/42/stock-adjustments
  -> AdjustStockInput { delta: -2, reason: "order-reservation" }
  -> AdjustStockCommand { id: 42, delta: -2, reason: "order-reservation" }
  -> AdjustStockHandler
  -> Product::reserveStock(2, "order-reservation")
  -> ProductResponse
```

## Regla práctica

- Un DTO HTTP no sale de Infrastructure.
- Un comando, consulta o DTO de respuesta no conoce HTTP, Doctrine ni API Platform.
- Una entidad de dominio contiene comportamiento y reglas, no formatos JSON ni SQL.
- Las dependencias externas se acceden mediante puertos definidos hacia dentro y adaptadores implementados hacia fuera.

## Dependencias prohibidas: ejemplos concretos

La arquitectura se protege mejor con ejemplos claros que con nombres de carpetas solamente.

### Prohibido: Domain depende de Infrastructure

```php
// ❌ src/Domain/Product/Entity/Product.php
use App\Infrastructure\Persistence\Doctrine\DoctrineProductRepository;
```

Una entidad no debe conocer cómo se persiste. Si necesita recuperar o guardar datos, el caso de uso debe hacerlo a través de un contrato del dominio, como `ProductRepositoryInterface`.

### Prohibido: Application depende de un adaptador concreto

```php
// ❌ src/Application/Product/Command/AdjustStockHandler.php
use App\Infrastructure\Persistence\Doctrine\DoctrineProductRepository;

public function __construct(DoctrineProductRepository $products) {}
```

La dependencia correcta es la abstracción definida hacia dentro:

```php
// ✅
public function __construct(ProductRepositoryInterface $products) {}
```

### Prohibido: controlador HTTP consulta Doctrine directamente

```php
// ❌ src/Infrastructure/Http/Controller/SearchController.php
$this->entityManager->getRepository(User::class)->createQueryBuilder('u');
```

En este proyecto, la convención implementada es Controller → Query Bus → Handler → puerto de lectura → adaptador; `GlobalSearchHandler` y `DoctrineGlobalSearchReadModel` son la referencia actual. El Query Bus no es un requisito de Clean Architecture: un controlador también puede invocar un caso de uso directamente si sigue dependiendo de una abstracción de Application y no de detalles de infraestructura.

## Garantías que debe declarar cada puerto

Una interfaz no basta por sí misma: su contrato debe expresar comportamiento observable.

| Puerto | Garantías que conviene declarar y probar |
| --- | --- |
| Repositorio de escritura | Qué error representa un recurso inexistente; si `save()` hace flush; límites transaccionales; bloqueo pesimista u optimista cuando modifica agregados concurrentemente. |
| Puerto de lectura | Orden, paginación, filtros admitidos, consistencia esperada y si devuelve proyecciones o agregados. |
| Publicador de eventos | Idempotencia, persistencia atómica con el cambio de dominio y reintentos seguros. El outbox es el mecanismo implementado para registrar eventos; la atomicidad y los reintentos deben documentarse y probarse explícitamente. |
| Almacenamiento de archivos | Semántica ante archivo inexistente, atomicidad de `store()`, limpieza tras errores y si los nombres son idempotentes. |
| Mailer | Si el envío es síncrono o encolado, política de reintento y qué ocurre ante un fallo de proveedor. |

**Implementado:** `DomainEventPublisherInterface::publish()` se implementa mediante `OutboxPublisher`, que registra el evento en `outbox_events`.

**Recomendado:** definir y probar la frontera transaccional, la idempotencia del consumidor y los reintentos de entrega antes de afirmar entrega fiable de extremo a extremo.
