# Instrucciones del Proyecto — InfoMeta

Este proyecto corresponde al **Sistema Web Transaccional de Gestión de Ventas, Inventario, Ensamblaje y Servicio Técnico** para **InfoMeta** (PHP + Laravel + Blade + Tailwind CSS + MySQL InnoDB).

## Regla Obligatoria Previa a Cualquier Cambio

**Antes de diseñar, crear o modificar cualquier módulo, migración, modelo, controlador, servicio, vista o prueba**, DEBES leer y consultar obligatoriamente el documento:

- [`docs/REGLAS_INFOMETA.md`](docs/REGLAS_INFOMETA.md)

Debes respetar estrictamente todas las reglas de negocio, alcances, roles, restricciones de inventario, transacciones ACID, trazabilidad S/N, tasas de cambio, separación de estados, códigos oficiales, tipos `DECIMAL(10,2)` e inmutabilidad definidos en dicho archivo. Ninguna implementación puede contradecir o flexibilizar lo establecido en `docs/REGLAS_INFOMETA.md`.

## Estándar Visual y Sistema de Diseño Oficial

**Todas las vistas Blade futuras** deben seguir estrictamente el sistema de diseño oficial documentado en:

- [`docs/DESIGN_SYSTEM_REF.html`](docs/DESIGN_SYSTEM_REF.html)
- [`resources/css/app.css`](resources/css/app.css)

Debes reutilizar los **design tokens** (`:root`), las tipografías oficiales (**Inter**, **Jockey One**, **JetBrains Mono**) y las clases visuales estándar: `.sidebar`, `.topbar`, `.page-header`, `.kpi-grid`, `.card`, `.toolbar`, `.data-table`, `.badge-*`, `.banner-*`, `.modal-card`, `.btn-*`.
