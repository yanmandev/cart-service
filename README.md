# cart-service

API-сервис расчёта корзины интернет-магазина (Yii2 basic, PHP 8.5).

Требования задания: [docs/base.md](docs/base.md).

## Запуск

Нужен только Docker.

```bash
docker compose up -d --build
docker compose exec php composer install
```

Сервис доступен на `http://localhost:8090` (порт меняется переменной `HTTP_PORT`).

Проверка:

```bash
curl http://localhost:8090/api/ping
```

```json
{
    "success": true,
    "status": 200,
    "data": {
        "message": "pong",
        "service": "cart-service",
        "env": "dev",
        "time": "2026-12-05T17:25:30+03:00"
    }
}
```

## Тесты и кодстайл

```bash
docker compose exec php composer test     # Codeception, unit-suite
docker compose exec php composer cs       # проверка PSR-12 (phpcs)
docker compose exec php composer cs-fix   # автоисправление (phpcbf)
```

## Окружения

Переменные читаются через `vlucas/phpdotenv` в [config/bootstrap.php](config/bootstrap.php). Приоритет:

1. реальные переменные окружения (docker-compose, CI);
2. `.env.{APP_ENV}` — переопределения окружения (например, `.env.dev`);
3. `.env` — базовые значения (production).

`docker-compose.yml` выставляет `APP_ENV=dev`. Секретов в файлах нет; локальные переопределения — в `.env.local` (в `.gitignore`).

## Формат ответа

Любой ответ API (включая ошибки) оборачивается в конверт — см. [components/api/ApiResponseEnvelope.php](components/api/ApiResponseEnvelope.php):

```json
{ "success": false, "status": 404, "data": { "name": "Not Found", "message": "..." } }
```

## Структура

```
components/   инфраструктура: базовый API-контроллер, конверт ответа, чтение JSON
config/       конфиги (bootstrap, common, web, console, test, routes)
controllers/  контроллеры; API — в controllers/api
data/         JSON-данные: каталог, категории, юрлица, промокоды
docker/       Dockerfile, php.ini, vhost Apache
docs/         требования и решения
models/       доменные классы (обычные PHP-классы, без Active Record)
repositories/ интерфейсы репозиториев и их JSON-реализации
services/     сервисы расчёта
tests/        Codeception
```
