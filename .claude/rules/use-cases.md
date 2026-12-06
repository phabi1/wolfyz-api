---
paths:
  - "src/**/*.php"
---

# Convention des Use Cases PHP (`Input` / `Output` / `execute`)

## 1. Structure des dossiers et namespaces (PSR-4)
Chaque use case possède son propre dossier isolé dans la couche applicative (adaptez `src/Application/UseCase` et `App\Application\UseCase` à votre projet) :

```text
src/Application/UseCase/
└── CreateOrder/
    ├── CreateOrderUseCase.php
    ├── CreateOrderInput.php
    └── CreateOrderOutput.php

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
