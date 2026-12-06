---
paths:
  - "src/**/*.php"
---

# Convention des Use Cases PHP (`Input` / `Output` / `execute`)

## 1. Structure des dossiers et namespaces (PSR-4)
Les use cases sont rangés par module, dans le dossier `UseCase/` du module (`src/<Module>/UseCase/`, namespace `App\<Module>\UseCase`), éventuellement dans un sous-dossier thématique (`Registration/`, `Request/`, `Subscription/`...). L'Input et l'Output sont dans le même dossier que leur use case, sans dossier par use case :

```text
src/Event/UseCase/
├── CopyEventUseCase.php
├── CopyEventInput.php
└── Registration/
    ├── CheckoutPaymentUseCase.php
    ├── CheckoutPaymentInput.php
    └── CheckoutPaymentOutput.php
```

- Nommage : `XxxUseCase`, `XxxInput`, `XxxOutput`, avec le même préfixe `Xxx`.
- Chaque use case a un Input. Il n'a un Output que s'il renvoie des données structurées ; une entité (`\stdClass`), un scalaire ou `void` se renvoie tel quel.
- Le use case implémente `App\Core\UseCase\UseCaseInterface` et déclare ses types : `@implements UseCaseInterface<XxxInput, XxxOutput>`, avec `execute(object $input)`.
- Il est déclaré comme service dans `config/services/<module>.php`, avec le tag `use-case`, et on l'appelle par cet identifiant via le bus :

```php
// config/services/event.php
'wolf-events.use-case.copy_event' => [
    'class' => \App\Event\UseCase\CopyEventUseCase::class,
    'arguments' => ['@entity.manager'],
    'tags' => [
        ['name' => 'use-case', 'value' => 'wolf-events.copy_event']
    ],
],

// dans un contrôleur
$event = $this->useCaseBus('wolf-events.copy_event', new CopyEventInput(eventId: $eventId));
```

## 2. Classes `final` et propriétés `readonly`

### Input et Output
- Toujours déclarés `final class` : ce sont des objets de données, on ne les étend pas.
- Toutes les propriétés sont `public readonly` et promues dans le constructeur. Aucun setter, aucune propriété modifiable après construction.
- Les propriétés sont en camelCase. Les valeurs optionnelles ont une valeur par défaut dans le constructeur.

```php
final class CopyEventInput
{
    public function __construct(
        public readonly int $eventId,
        public readonly string $title = '',
    ) {
    }
}
```

- Un Output qui a plusieurs formes (erreur, redirection...) garde des propriétés `public readonly` et expose des constructeurs nommés (`::error()`, `::redirect()`) ; son constructeur est alors `private`.
- Un Output est un simple objet de données : il n'implémente pas `JsonSerializable` et ne connaît pas la forme de la réponse HTTP.

### Réponse HTTP
- C'est le contrôleur qui transforme le résultat du use case en réponse, avec le helper `serialize` : `$this->serialize($output)`. Il renvoie les propriétés publiques, dans l'ordre de déclaration, avec des clés en snake_case (`redirectUrl` donne `redirect_url`), récursivement. Les entités (`\stdClass`) et les scalaires restent tels quels.
- Pour un Output à plusieurs formes, `$this->serialize($output, skipNull: true)` laisse de côté les propriétés nulles.
- Toute autre forme (liste nue, clés conditionnelles, enveloppe `success`) se construit dans le contrôleur.

```php
$res = $this->useCaseBus('wolf-events.get_event', new GetEventInput(id: $eventId));

return $this->serialize($res);
```

### Use case
- Déclaré `final class`, comme l'Input et l'Output.
- Les dépendances injectées sont des propriétés `private readonly`, promues dans le constructeur quand c'est possible.

```php
final class CopyEventUseCase implements UseCaseInterface
{
    public function __construct(
        private readonly EventRepositoryInterface $eventRepository,
    ) {
    }
}
```
