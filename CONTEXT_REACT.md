# Project Context: React Admin Panel (inside Laravel 13 Monolith)

## 1. Tech Stack & Tooling

- **React:** 18.3.1 | **Language:** TypeScript 5.9.3 (strict)
- **Bundler:** Vite 6.4 (`laravel-vite-plugin`)
- **Routing:** `react-router-dom` v7.18
- **Rich Text & Security:** `ckeditor5` + `@ckeditor/ckeditor5-react`, `dompurify`
- **HTTP Client / State:** Native `fetch` API & React Hooks (no Axios, no Redux/TanStack Query installed yet)
- **Testing:** Vitest 5 + `@testing-library/react` + `jsdom`

## 2. Backend Integration & Auth Rules

- **Base API URL:** `/react/api` (same-origin Laravel 13 monolith)
- **Auth Mechanism:** Laravel `web` session cookies (Fortify + Spatie roles: `admin|teacher|superuser`).
- **Mandatory Fetch Headers:**
    - Always send `Accept: 'application/json'` (prevents Laravel 302 redirect on 401/422).
    - Always send `credentials: 'same-origin'`.
    - For `POST`, `PUT`, `PATCH`, `DELETE`: include `X-CSRF-TOKEN` (from `<meta name="csrf-token">`) or `X-XSRF-TOKEN` cookie.
    - Handle `401` / `419` globally (e.g., redirect to `/login` or refresh session).

## 3. Domain Entities & ID Types

- Courses, Modules, Lessons -> numeric `id: number`
- Quizzes, QuestionGroups, Questions -> string `uuid: string`

## 4. Coding Rules

- Strictly TypeScript: type all API payloads, responses, and component props.
- Never call `fetch()` directly inside UI components — isolate all HTTP calls in a shared API client (`apiClient`) and domain service modules.
- Always sanitize any rendered HTML from CKEditor via `DOMPurify.sanitize()`.

## 5. Directory Structure (Key Folders)

```text
resources/js/admin/
├── app
│   ├── app.tsx
│   └── routes
│       └── index.tsx
├── entities
│   ├── ai
│   │   ├── api
│   │   └── model
│   ├── category
│   │   ├── api
│   │   └── model
│   ├── course
│   │   ├── api
│   │   └── model
│   ├── lesson
│   │   ├── model
│   │   └── queries
│   ├── media
│   │   ├── api
│   │   └── model
│   ├── module
│   │   ├── api
│   │   └── model
│   ├── question
│   │   ├── api
│   │   └── model
│   ├── questionAnswer
│   │   └── model
│   ├── questionGroup
│   │   ├── api
│   │   └── model
│   ├── questionOption
│   │   └── model
│   ├── quiz
│   │   ├── api
│   │   ├── model
│   │   └── queries
│   └── topic
│       ├── api
│       └── model
├── features
│   ├── course
│   │   └── create
│   ├── lesson
│   │   ├── lib
│   │   └── model
│   ├── question
│   │   └── model
│   ├── questionGroup
│   │   ├── model
│   │   └── utils
│   └── quiz
│       ├── lib
│       └── model
├── pages
│   ├── courses
│   │   ├── create
│   │   ├── details
│   │   ├── list
│   │   └── routes.tsx
│   ├── error
│   │   └── ui
│   ├── lessons
│   │   ├── routes.tsx
│   │   └── ui
│   ├── modules
│   │   └── routes.tsx
│   ├── not-found
│   │   └── ui
│   ├── questionGroups
│   │   ├── create
│   │   ├── details
│   │   ├── edit
│   │   └── routes.tsx
│   └── quizzes
│       ├── routes.tsx
│       └── ui
├── shared
│   ├── api
│   │   ├── errors
│   │   ├── fetchJson.ts
│   │   ├── fetchLoaderData.ts
│   │   ├── fetchMultipart.ts
│   │   └── utils
│   ├── constants
│   │   ├── api.ts
│   │   └── links.ts
│   ├── hooks
│   │   ├── useAiQuestionForm.ts
│   │   ├── useDebounce.ts
│   │   └── usePagination.ts
│   ├── lib
│   │   ├── buildPagination.ts
│   │   ├── buildQuery.ts
│   │   ├── ckeditor
│   │   └── converter.ts
│   ├── model
│   │   └── useEntityMutation.ts
│   ├── types
│   │   ├── form.ts
│   │   └── pagination.ts
│   └── ui
│       ├── blocks
│       ├── breadcrumbs
│       ├── form
│       ├── modal
│       ├── pagination
│       ├── select-difficulty
│       ├── select-paid-type
│       ├── table
│       └── textarea-editor
└── widgets
    └── layout
        ├── BaseLayout.tsx
        └── PageLayout.tsx
```
