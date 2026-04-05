# WordPress Hybrid-Headless E-Commerce Boilerplate

A high-performance, modular e-commerce architecture bridging a legacy WordPress/WooCommerce backend with a modern React (DOM Hydration) frontend. 

**Note:** *This is a sanitized, generalized boilerplate extracted from production architectures I have engineered for multiple clients. Client-specific UI, data, and proprietary assets have been removed.*

## 🧠 Architecture Overview

This project bypasses the traditional, slow WooCommerce jQuery/PHP templating system in favor of an **"Island Architecture"** (Hybrid-Headless). 

1. **Backend (PHP 8):** Acts as a headless data provider and routing engine.
2. **Frontend (React + TypeScript):** Injected into specific DOM nodes (Hydration) to handle highly interactive flows (Cart, Checkout, Off-canvas menus, Modals).

### Key Technical Highlights

* **Custom Dependency Injection (DI) Container:** The PHP backend utilizes a custom DI container and Service Providers to ensure decoupled, testable, and highly modular business logic.
* **Redux Toolkit & RTK Query:** Global state management and API data fetching. Includes custom middleware for GA4 / Meta Pixel event tracking.
* **Store API Extension:** Hooks deeply into the WooCommerce Store API (`/wc/store/v1`) to inject custom schemas, promo rules (Buy X Pay Y), and delivery estimations directly into the JSON payloads.
* **Zod Validation:** Strict TypeScript validation schemas for forms, including custom Turkish e-commerce requirements (TCKN / VKN validation).
* **Vite Build Pipeline:** Automated asset bundling with Hot Module Replacement (HMR) routed through a Dockerized PHP environment.

## 📁 Repository Structure

* `/plugin-ecommerce-core`: Registers the DI container, custom REST endpoints, API schema extensions, and global React app hydration.
* `/theme-client-theme`: Contains SCSS overrides, template files, and layout definitions relying on the core plugin.

## ⚡ Notable Code to Review

If you are reviewing this code for an interview, I highly recommend checking out:

1. `plugin-ecommerce-core/app/Core/DI/DIContainer.php` - Custom IoC container.
2. `plugin-ecommerce-core/app/Features/Checkout/StoreApiExtensions/` - How I extend WooCommerce REST schemas.
3. `theme-client-theme/assets/src/js/app/api.ts` - RTK Query configuration with smart nonce/token invalidation.
4. `theme-client-theme/assets/src/js/app/analyticsMiddleware.ts` - Intercepting Redux actions for analytics.