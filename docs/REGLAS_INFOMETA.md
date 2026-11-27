# Reglas y Estándares Obligatorios — Sistema InfoMeta (V1.0)

> **Referencia obligatoria** para el desarrollo del **Sistema Web Transaccional de Gestión de Ventas, Inventario, Ensamblaje y Servicio Técnico** de **InfoMeta**.
>
> **Stack tecnológico:** PHP + Laravel + Blade + Tailwind CSS + MySQL (InnoDB).

---

## 1. Alcance V1.0 (RN-08)
- Control interno exclusivo.
- **Prohibido incluir:** facturación electrónica del SIN, cálculos impositivos (IVA/IT), trámites aduaneros, gráficos predictivos o chat interno.

## 2. Roles estrictos (RN-06)
- Exactamente **4 roles**:
  1. `Administrador`
  2. `Asesor de Ventas`
  3. `Cajero`
  4. `Técnico de Ensamblaje`
- Cada cuenta tiene un **ÚNICO rol** (sin privilegios cruzados).

## 3. Inventario desacoplado (RF-01, RN-02, RN-05)
- Campos obligatorios de control de inventario:
  - `stock_fisico`
  - `stock_reservado`
  - `stock_cuarentena`
  - `stock_disponible = stock_fisico - stock_reservado`
- Todo producto nuevo nace con **stock 0**.
- **Prohibido stock negativo.**
- Las unidades defectuosas (RMA) se aíslan en `stock_cuarentena` y **nunca suman al stock vendible**.

## 4. Descuento exclusivo en Caja bajo ACID (RN-03, CU-08)
- El inventario físico solo se descuenta automáticamente al confirmarse la **liquidación TOTAL en Caja** (generando `SAL-000000`), bajo transacciones ACID (MySQL InnoDB).
- Los anticipos mantienen el stock en `stock_reservado`.
- **Excepciones únicas:** consumos internos en reparaciones gratuitas y reemplazos RMA con stock propio; ambos requieren obligatoriamente autorización `AUT` (CU-21), sin ejecutar CU-08.

## 5. Dependencia de pago para Ensamblaje (RN-04)
- Una `ORD` con ensamblaje solo aparece al Técnico si Caja confirmó **pago total o anticipo**.
- Las reparaciones (`REP`) sí ingresan directo a diagnóstico **sin pago previo**.

## 6. Trazabilidad S/N y fotos (RN-01, RNF-11)
- Es **obligatorio** escanear el número de serie (`S/N`) y subir una foto legible de la etiqueta (comprimida en formato **WebP < 500 KB**) en ensamblajes y ventas directas serializadas **antes de finalizar/entregar**.

## 7. Tasas de cambio (RN-09)
- El `Administrador` fija y bloquea diariamente:
  - **Tasa USD:** solo lectura en Preventa y Caja.
  - **Tasa USDT:** exclusiva para Compras (CU-11).
- Los clientes pagan solo en **BOB**, **USD** o **mixto BOB+USD** (**nunca USDT**).
- Toda transacción guarda su **tasa histórica**.

## 8. Independencia de estados (RN-12)
- Mantener siempre separados:
  - `estado_financiero`
  - `estado_tecnico`
  - `estado_entrega`
- Pagar o terminar el armado **nunca** marca la orden como entregada; toda entrega se registra exclusivamente en **CU-19**.

## 9. Presupuestos de reparación (RN-13)
- Toda `REP` con costo requiere aprobación registrada por el `Asesor de Ventas` (**CU-22**) con versionado (`v1`, `v2`, etc.).

## 10. Códigos oficiales y precisión monetaria
- **Códigos oficiales:**
  - Cotizaciones: `COT-000000`
  - Órdenes: `ORD-000000`
  - Compras: `COM-000000`
  - Ingresos de inventario: `ING-000000`
  - Salidas de inventario: `SAL-000000`
  - Reparaciones: `REP-000000`
  - Garantías / RMA: `RMA-000000`
  - Autorizaciones: `AUT-000000`
  - SKU de productos: `CAT-MAR-000000`
- **Precisión monetaria:** Todos los montos monetarios deben usar `DECIMAL(10,2)`.

## 11. Inmutabilidad y auditoría (RNF-08, RN-07)
- **Prohibido eliminar físicamente** ventas, pagos o movimientos de inventario.
- Todo ajuste requiere justificación obligatoria y registro en `BITACORA_AUDITORIA`.
