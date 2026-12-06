# CLAUDE.md

Сервис расчёта корзины интернет-магазина (тестовое задание). Требования и принятые решения: [docs/base.md](docs/base.md).

## Стек

- PHP 8.5 в Docker (`php:8.5-apache`), Yii2 2.0.55, шаблон basic, урезанный под API.
- Конфигурация через `vlucas/phpdotenv`: `.env` — базовые значения, `.env.{APP_ENV}` переопределяет (`.env.dev`), реальные переменные окружения важнее обоих.
- Деньги считаем через `bcmath` (`models/shared/Money`), округляем до целых рублей только в конце.
- Время всегда московское; текущий момент берём только из `ClockInterface` (в тестах `FixedClock`), никаких `new DateTime()` в бизнес-логике.
- Данные — JSON-файлы в `data/`, без БД и Active Record.
- Тесты: Codeception 5 (unit-suite). Кодстайл: PHP_CodeSniffer, PSR-12.

## Команды

Всё выполняется в контейнере; локальный PHP на машине 7.4 и не подходит.

```bash
docker compose up -d --build              # поднять сервис на http://localhost:8090
docker compose exec php composer install
docker compose exec php composer test     # unit-тесты
docker compose exec php composer cs       # phpcs
docker compose exec php composer cs-fix   # phpcbf
docker compose exec php composer check    # тесты + phpcs; должен быть зелёным перед коммитом
curl http://localhost:8090/api/ping       # проверка API
docker build -f docker/php/Dockerfile.prod -t cart-service:prod .   # продакшен-образ (Render, render.yaml)
```

Локальный `docker/php/Dockerfile` — для разработки (код подключён томом). Продакшен — `docker/php/Dockerfile.prod`: код и зависимости без dev внутри образа, `APP_ENV=prod`, порт из `PORT`. Новые файлы, не нужные в образе, добавляем в `.dockerignore`.

## Структура

```
components/    инфраструктура: базовый ApiController, конверт ответа, часы, чтение JSON
config/        bootstrap (dotenv), common/web/console/test, container (DI), routes
controllers/   контроллеры; API — controllers/api
forms/         формы запросов (yii\base\Model): проверка входа и сборка доменных объектов
data/          JSON-данные: products, categories, legal_entities, promo_codes, settings
models/        предметная область: shared (Money, Percent, DateRange), catalog, promo, cart
repositories/  интерфейсы репозиториев; json/ — реализации поверх JsonFileReader
services/      сервисы расчёта: CartCalculator, CategoryTree, DeliveryCalculator, GiftResolver, PaymentSplitter
  pricing/     скидки-стратегии (DiscountInterface), LinePricer, PromoCodeValidator
tests/Unit/    тесты, структура повторяет код
web/cart/      страница корзины: Vue 3 с CDN без сборки (index.html, app.js, style.css), расчёт только через API
```

## Соглашения по коду

- `declare(strict_types=1)` в каждом файле, классы `final`, сущности и value objects — `readonly`.
- Зависимости — через конструктор и интерфейсы; привязки интерфейсов к реализациям в `config/container.php`.
- Ответ API всегда в конверте `{"success": bool, "status": int, "data": ...}` (`ApiResponseEnvelope`), контроллеры возвращают только `data`.
- Ошибки данных в JSON — `StorageException` с указанием файла и номера записи.
- Сообщения исключений пишем на английском.
- Сообщения коммитов — на русском, короткие.

## Правила

- **Комментарии к коду пишем на русском** (PHPDoc, однострочные, комментарии в конфигах).
- **Не коммитим самостоятельно.** Коммиты делает разработчик; изменения оставляем в рабочей копии, коммит — только по явной просьбе. Перед тем как отдать работу, прогоняем `composer check`.
- **Тесты пишем только по запросу.** Без явной просьбы новые тесты не добавляем.
- **Над каждым тест-кейсом — краткий комментарий**, что именно проверяется:

  ```php
  // Скрытая категория не даёт свою акцию, но акция родителя продолжает действовать.
  public function testHiddenCategoryGivesNoPromotionButParentStillDoes(): void
  ```

- Codeception 5.3 не понимает атрибут `#[DataProvider]` — используем аннотацию `@dataProvider`.
