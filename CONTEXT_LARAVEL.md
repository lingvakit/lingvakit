# Project Context: Chinese Learning Platform (Laravel 13 Monolith)

## 1. Tech Stack & Packages

- **PHP:** ^8.4 (`declare(strict_types=1);` everywhere)
- **Framework:** Laravel 13 (migrated from Laravel 9)
- **Auth & Roles:** `laravel/fortify`, `spatie/laravel-permission` (roles: `admin`, `teacher`, `superuser`), `laravel/passport` (installed, but React Admin uses `web` session auth)
- **Other Key Packages:** `guzzlehttp/guzzle`, `intervention/image` v2.7, `cviebrock/eloquent-sluggable`, `kwn/php-rdkafka-stubs` (Kafka)
- **Testing:** Pest v5 (`pestphp/pest`)

## 2. Architecture & Code Conventions

- **Legacy Code:** Located in `app/Http/Controllers` (Site, Chat, old Admin/AJAX), `app/Libraries` (classmap), `bootstrap/helpers.php`.
- **New React Admin API:** Clean invokable single-action controllers located in `App\UI\Http\Api\Admin\Controllers\{Domain}\{Action}Controller`.
- **Routing:** `routes/react-admin.php` (included in `routes/web.php`).
    - Prefix: `/react/api` | Name prefix: `react.`
    - Middleware: `['web', 'auth', 'role:admin|teacher|superuser']`
- **ID Conventions:**
    - Monolith entities (`courses`, `modules`, `lessons`): integer `{id}` (`whereNumber('id')`).
    - Microservice entities (`quizzes`, `questionGroups`, `questions`): `{uuid}` (`whereUuid('uuid')`).

## 3. Existing React Admin Endpoints (`/react/api`)

- `GET /media`, `POST /media/upload` (`throttle:30,1`)
- `GET /categories`
- `GET|POST /courses`, `GET|PUT /courses/{id}`
- `POST /modules`, `GET|PUT /modules/{id}`
- `POST /lessons`, `GET|PUT|DELETE /lessons/{id}`
- `POST /quizzes`, `GET|PUT /quizzes/{uuid}`
- `POST /questionGroups`, `GET|PUT /questionGroups/{uuid}`
- `POST /questions`, `PATCH /questions/{uuid}/answer`

## 4. External Microservices (Symfony)

- **Quiz MS:** Stores quizzes, question groups, questions, and student results (referenced by UUID).
- **Media MS:** Media storage and URL resolution.
- **Notification MS:** Async email notifications (Kafka).
- **AI MS:** GigaChat API integration.

## 5. Known Issues to Keep in Mind

- React Admin uses `web` session auth: all API endpoints MUST return JSON (`401`/`403`/`422`), never HTML redirects.
- Legacy `routes/web.php` has unprotected `ckeditor/upload` and `ajax/files/{fileType}` routes.

## 6. Directory Structure (Key Folders)

```text
app/
├── Actions
│   ├── Auth
│   └── Fortify
│       ├── PasswordValidationRules.php
│       ├── ResetUserPassword.php
│       ├── UpdateUserPassword.php
│       └── UpdateUserProfileInformation.php
├── Application
│   ├── Auth
│   ├── Category
│   │   ├── Dto
│   │   ├── Queries
│   │   └── ReadModel
│   ├── Course
│   │   ├── Dto
│   │   ├── Handlers
│   │   └── Mapper
│   ├── Lesson
│   │   ├── Dto
│   │   ├── Handlers
│   │   └── Mapper
│   ├── Media
│   │   ├── Dto
│   │   ├── Handlers
│   │   ├── Helper
│   │   └── Mapper
│   ├── Module
│   │   ├── Dto
│   │   ├── Handlers
│   │   └── Mapper
│   ├── Quiz
│   │   ├── Dto
│   │   ├── Handlers
│   │   ├── Mapper
│   │   └── UseCase
│   ├── Topic
│   │   ├── Dto
│   │   ├── Mapper
│   │   └── Service
│   └── User
│       ├── Actions
│       └── Dto
├── Broadcasting
│   └── KafkaChannel.php
├── Console
│   ├── Commands
│   │   ├── MigrateFileCommand.php
│   │   └── MigrateQuizDataCommand.php
│   └── Kernel.php
├── Domain
│   ├── Course
│   │   └── Enum
│   ├── Lesson
│   │   ├── Entity
│   │   └── Repository
│   ├── Media
│   │   └── Enum
│   ├── Module
│   │   └── Entity
│   ├── Quiz
│   │   ├── Entity
│   │   ├── Enum
│   │   ├── Repository
│   │   └── ValueObject
│   ├── Topic
│   │   ├── Entity
│   │   ├── Enum
│   │   └── Repository
│   └── User
├── Dto
│   └── UserDto.php
├── Exceptions
│   ├── CourseNotExistsException.php
│   ├── Handler.php
│   ├── LanguageNotExistsException.php
│   ├── LessonNotExistsException.php
│   ├── ModuleNotExistsException.php
│   ├── ResetPasswordUserNotExistsException.php
│   └── TopicNotExistsException.php
├── Http
│   ├── Controllers
│   │   ├── Admin
│   │   ├── ArticleController.php
│   │   ├── ChatController.php
│   │   ├── CKEditorController.php
│   │   ├── Controller.php
│   │   ├── OrderController.php
│   │   ├── RubricController.php
│   │   ├── SettingController.php
│   │   ├── SiteController.php
│   │   ├── System
│   │   ├── UserController.php
│   │   ├── UserResultController.php
│   │   └── UserTopicController.php
│   ├── Kernel.php
│   └── Middleware
│       ├── Authenticate.php
│       ├── EncryptCookies.php
│       ├── LocaleMiddleware.php
│       ├── PreventRequestsDuringMaintenance.php
│       ├── RedirectIfAuthenticated.php
│       ├── StaffMiddleware.php
│       ├── TrimStrings.php
│       ├── TrustHosts.php
│       ├── TrustProxies.php
│       └── VerifyCsrfToken.php
├── Infrastructure
│   └── Persistence
│       ├── Eloquent
│       ├── QueryBuilder
│       ├── Repository
│       └── Trait
├── Integration
│   ├── Media
│   │   ├── Client
│   │   ├── Dto
│   │   └── Exception
│   └── Quiz
│       ├── Client
│       ├── Dto
│       ├── Exception
│       └── Mapper
├── Kafka
│   ├── Exception
│   │   ├── ProducerConfException.php
│   │   ├── ProducerSendException.php
│   │   └── TopicNotFoundException.php
│   ├── Payload
│   │   └── PayloadInterface.php
│   ├── Producer
│   │   ├── BaseProducer.php
│   │   ├── HandlerProducer.php
│   │   ├── PayloadProducerInterface.php
│   │   ├── ProducerInterface.php
│   │   └── Producer.php
│   └── TopicConfig.php
├── Libraries
│   └── yookassa
│       ├── autoload.php
│       ├── Client
│       ├── Client.php
│       ├── Common
│       ├── configuration.json
│       ├── Helpers
│       ├── Model
│       └── Request
├── Listeners
│   ├── RegisterUserEmailKafka.php
│   ├── SendVerifiedEmailKafka.php
│   └── SendVerifyEmailKafka.php
├── Mail
│   ├── Feedback.php
│   ├── OrderPurchased.php
│   └── OrderPurchasedToAdmin.php
├── Models
│   ├── Article.php
│   ├── Captcha.php
│   ├── Cart.php
│   ├── ChatMessage.php
│   ├── ChatMessageStatus.php
│   ├── Chat.php
│   ├── Country.php
│   ├── FeedbackMessage.php
│   ├── Group.php
│   ├── LMS
│   │   ├── Category.php
│   │   ├── ConformityOption.php
│   │   ├── Conformity.php
│   │   ├── Course.php
│   │   ├── CourseReview.php
│   │   ├── HomeWorkResult.php
│   │   ├── Language.php
│   │   ├── LessonAudio.php
│   │   ├── LessonFile.php
│   │   ├── LessonHomeWork.php
│   │   ├── Lesson.php
│   │   ├── LessonPresentation.php
│   │   ├── LessonVideo.php
│   │   ├── PresentationSlide.php
│   │   ├── QuestionAudio.php
│   │   ├── Question.php
│   │   ├── QuestionType.php
│   │   ├── Quiz.php
│   │   ├── ResultAnswer.php
│   │   ├── Result.php
│   │   ├── ResultPoint.php
│   │   ├── Stage.php
│   │   ├── TopicComment.php
│   │   └── Topic.php
│   ├── MediaFile.php
│   ├── MetaCourse.php
│   ├── OrderDetail.php
│   ├── Order.php
│   ├── OrderStatus.php
│   ├── Payment.php
│   ├── Promocode.php
│   ├── Rubric.php
│   ├── Session.php
│   ├── Setting.php
│   └── User.php
├── Notifications
│   ├── ResetPassword.php
│   ├── VerifiedEmail.php
│   ├── VerifyEmail.php
│   └── WelcomeSetPasswordEmail.php
├── Policies
│   └── CoursePolicy.php
├── Providers
│   ├── ApplicationServiceProvider.php
│   ├── AppServiceProvider.php
│   ├── AuthServiceProvider.php
│   ├── BroadcastServiceProvider.php
│   ├── EventServiceProvider.php
│   ├── FortifyServiceProvider.php
│   ├── IntegrationServiceProvider.php
│   ├── KafkaServiceProvider.php
│   ├── RepositoryServiceProvider.php
│   └── RouteServiceProvider.php
├── Support
└── UI
    ├── Exception
    │   └── FileTypeNotExistsException.php
    └── Http
        └── Api
```
