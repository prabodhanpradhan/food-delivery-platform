# API + Web guide

Auth API uses Sanctum bearer tokens. Web UI uses session login.

## Demo users (password: `password`)

| Email | Role |
|-------|------|
| `customer@food.test` | Customer |
| `owner@food.test` | Restaurant owner |
| `rider@food.test` | Rider |
| `admin@food.test` | Admin |

## Web flows

| Area | URLs |
|------|------|
| Browse | `/`, `/restaurants`, `/restaurants/{id}` |
| Auth | `/login` (signup drawer) |
| Cart/Checkout | `/cart`, `/checkout` |
| Orders | `/orders`, `/orders/{id}` |
| Addresses | `/addresses` |
| Owner | `/owner` |
| Rider | `/rider` |
| Admin | `/admin` |

## API (`/api/v1`)

- Auth: `/auth/register`, `/auth/login`, `/auth/me`, `/auth/logout`
- Addresses: CRUD under `/addresses`
- Catalog: restaurants, categories, menu-items
- Orders: list/create/show/status
- Delivery: show/assign/status
