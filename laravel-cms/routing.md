Markdown
# Laravel CMS Fluent Routing Engine 🚀

[![Latest Version on Packagist](https://img.shields.io/packagist/v/hmsoft/laravel-cms.svg?style=flat-square)](https://packagist.org/packages/hmsoft/laravel-cms)
[![Total Downloads](https://img.shields.io/packagist/dt/hmsoft/laravel-cms.svg?style=flat-square)](https://packagist.org/packages/hmsoft/laravel-cms)
[![License](https://img.shields.io/packagist/l/hmsoft/laravel-cms.svg?style=flat-square)](https://packagist.org/packages/hmsoft/laravel-cms)

**Laravel-CMS Routing** is a powerful, context-aware routing framework that replaces flat route files with a fluent, modular API. Designed for high-scale, multi-tenant, and polymorphic CMS architectures.

---

## 🧐 Philosophy
Standard Laravel routing is great for small apps but becomes unmanageable in large CMS platforms. This engine treats routes as **Module Blueprints**. It automates:
- **Surgical Model Binding**: Scopes IDs to specific types automatically.
- **Context Injection**: Injects hidden attributes (like `type` or `store_id`) into the Request.
- **Permission Enforcement**: Dynamically maps CRUD actions to RBAC policies.

---

## 🏗 Architecture Overview

The system uses a **Manager-Blueprint-Registrar** pattern:
1. **The Manager**: Orchestrates the boot process and surgical binding.
2. **The Blueprint**: Captures the fluent configuration state.
3. **The Registrar**: Expands a single module definition into a full RESTful API.



---

## 🛠 Installation

```bash
composer require hmsoft/laravel-cms
Publish the configuration:

Bash
php artisan vendor:publish --provider="HMsoft\Cms\Providers\RouteServiceProvider"
🚀 Usage Example
Transform your api.php from a mess into a masterpiece:

PHP
use HMsoft\Cms\Facades\CmsRoute;

// Standard Module with surgical binding & context injection
CmsRoute::category('product')
    ->prefix('product-categories')
    ->forceAttributes(['is_active' => true])
    ->optionalAuth(['sanctum'])
    ->withoutMiddlewareFor(['index', 'show'], ['auth:sanctum']);

// Nested Module (Automatic Double-Binding)
CmsRoute::module('blogs')
    ->prefix('organizations/{organization}/blogs')
    ->controller(OrganizationBlogController::class);
🛡 Security & Context Injection
The InjectCmsContext middleware ensures that your Controllers are always "Pure."

Problem: In polymorphic tables, you usually have to manually set $category->type = 'blog'.

Solution: The Router does it for you. The type is injected into the Request before it ever hits your validation.

📈 Roadmap & Scalability
[ ] Route Caching: High-performance serialization for 100+ modules.

[ ] OpenAPI Auto-Gen: Generate Swagger docs directly from Blueprints.

[ ] UI Dashboard: Visual route management interface.

📄 License
The MIT License (MIT). Please see License File for more information.