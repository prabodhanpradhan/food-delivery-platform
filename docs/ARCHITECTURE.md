# Modular architecture (SOLID + Service + Repository)

## Modules

```
app/Modules/
  Shared/      # base repository contract + BaseRepository
  Auth/        # users, login, roles
  Catalog/     # restaurants, menus (example wired)
  Ordering/    # cart, checkout, orders
  Delivery/    # riders, tracking
  Payments/    # charges, refunds
```

Each feature module follows the same layout:

```
ModuleName/
  Contracts/Repositories/   # interfaces (DIP)
  Repositories/Eloquent/    # data access
  Services/                 # business use-cases
  DTOs/                     # typed input data
  Models/
  Http/Controllers|Requests|Resources
  Providers/{Module}ServiceProvider.php
  Routes/api.php
  Database/Migrations/
  Actions|Enums|Events|Jobs|Policies|...
```

## Request flow

```
Route (module)
  → Controller
  → Service
  → Repository Interface
  → Eloquent Repository
  → Model / DB
  → API Resource
```

## SOLID

| Principle | Practice |
|-----------|----------|
| S | Controller / Service / Repository each do one job |
| O | Extend `BaseRepository`; add module methods without rewriting core |
| L | Implementations honor their repository interface |
| I | Module interfaces stay small (e.g. restaurant-only methods) |
| D | Services depend on interfaces; bindings live in the module provider |

## Adding a new feature inside a module

1. Model + migration under that module  
2. `XxxRepositoryInterface` + Eloquent `XxxRepository`  
3. Bind in `{Module}ServiceProvider` `$bindings`  
4. `XxxService`  
5. Controller + Request + Resource  
6. Register route in `Modules/{Module}/Routes/api.php`
