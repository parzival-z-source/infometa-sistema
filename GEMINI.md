# Instrucciones del Proyecto — InfoMeta

Este proyecto corresponde al **Sistema Web Transaccional de Gestión de Ventas, Inventario, Ensamblaje y Servicio Técnico** para **InfoMeta** (PHP + Laravel + Blade + Tailwind CSS + MySQL InnoDB).

## Regla Obligatoria Previa a Cualquier Cambio

**Antes de diseñar, crear o modificar cualquier módulo, migración, modelo, controlador, servicio, vista o prueba**, DEBES leer y consultar obligatoriamente el documento:

- [`docs/REGLAS_INFOMETA.md`](docs/REGLAS_INFOMETA.md)

Debes respetar estrictamente todas las reglas de negocio, alcances, roles, restricciones de inventario, transacciones ACID, trazabilidad S/N, tasas de cambio, separación de estados, códigos oficiales, tipos `DECIMAL(10,2)` e inmutabilidad definidos en dicho archivo. Ninguna implementación puede contradecir o flexibilizar lo establecido en `docs/REGLAS_INFOMETA.md`.
