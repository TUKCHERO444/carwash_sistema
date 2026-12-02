# Documento de Requisitos — Caja: conciliación digital y arqueo ciego

## Introducción

Extiende el módulo de Caja (spec `sistema-caja`) con tres capacidades que hoy no existen: (1) el **vendedor puede cerrar** la caja que abrió el administrador, con un **conteo de efectivo ciego**; (2) **conciliación de medios digitales** (Yape, Plin, Izipay, transferencia) por método de pago; y (3) la **diferencia de arqueo** visible en el Historial y en el reporte de Caja.

La caja sigue siendo **una sola sesión global por día**: el administrador la abre, el vendedor la cierra. No se crean turnos ni cajas paralelas.

**Fuera de alcance:** devoluciones, anulación de ventas/lavados, denominaciones de billetes, comprobantes electrónicos, tope de S/ 10,000, conciliación automática con APIs bancarias.

---

## Glosario

- **Conteo declarado**: efectivo físico que el vendedor declara al cerrar, sin conocer el esperado del sistema.
- **Cierre ciego**: cierre en el que quien cuenta no ve el efectivo esperado, los totales de la caja ni la diferencia.
- **Conciliación digital**: comparación, por método de pago no efectivo, entre lo que el sistema espera cobrar y lo que realmente se verificó en la app/banco.
- **Método digital**: registro de `metodos_pago` con `activo = true` y `es_efectivo = false`.
- **Estado de conciliación**: `pendiente` (hay métodos digitales con movimientos sin confirmar), `conciliada` (todos confirmados) o `no_aplica` (sin movimientos digitales).

---

## Requisitos

### Requisito 1: Separación de permisos de apertura y cierre

**User Story:** Como dueño de la mype, quiero que solo yo abra la caja y que el vendedor pueda cerrarla, para separar la custodia inicial del arqueo de fin de día.

#### Criterios de Aceptación

1. THE Sistema SHALL mantener la apertura bajo el permiso `gestionar-caja` (Administrador).
2. THE Sistema SHALL introducir el permiso `cerrar-caja` y asignarlo a los roles Administrador y Vendedor.
3. WHERE el usuario tiene `cerrar-caja`, WHEN existe una caja abierta, THE Sistema SHALL mostrarle la acción "Cerrar caja".
4. WHERE el usuario no tiene `gestionar-caja`, THE Sistema SHALL impedirle aperturar la caja y mostrar el mensaje "Un administrador debe aperturarla".
5. THE Sistema SHALL registrar en `cajas.arqueo_user_id` al usuario que cierra, aunque sea distinto de `cajas.user_id` (quien abrió).

---

### Requisito 2: Conteo ciego del vendedor

**User Story:** Como administrador, quiero que el vendedor declare el efectivo contado sin ver el esperado, para que el conteo sea una verificación real y no un ajuste al número del sistema.

#### Criterios de Aceptación

1. WHERE el usuario NO tiene `ver-resumen-caja`, WHILE registra el conteo, THE Sistema SHALL no mostrar el efectivo esperado, los totales de ingresos/egresos de la caja ni la diferencia.
2. THE Sistema SHALL guardar el conteo declarado antes de revelar cualquier resultado: `cajas.efectivo_contado`, `cajas.conteo_user_id` y `cajas.fecha_conteo`.
3. WHEN el usuario sin `ver-resumen-caja` envía el conteo, THE Sistema SHALL calcular la diferencia en el servidor sin devolverla en la respuesta.
4. IF la diferencia es distinta de cero y no hay observación, THEN THE Sistema SHALL solicitar una observación **sin revelar el monto del esperado ni de la diferencia**, manteniendo el conteo declarado inmutable.
5. IF la diferencia es cero, THEN THE Sistema SHALL cerrar la caja en el mismo envío.
6. THE Sistema SHALL impedir que el usuario que declaró el conteo lo modifique después de enviarlo. Solo un usuario con `ver-resumen-caja` podrá recontar al cerrar, y el conteo original SHALL conservarse.
7. WHEN el cierre se completa, THE Sistema SHALL mostrar al usuario sin `ver-resumen-caja` únicamente una confirmación, sin montos de esperado, contado ni diferencia.
8. WHERE el usuario tiene `ver-resumen-caja`, THE Sistema SHALL mantener el comportamiento actual: esperado visible, diferencia en vivo y observación obligatoria si difiere.

---

### Requisito 3: Conciliación de medios digitales

**User Story:** Como administrador, quiero confirmar cuánto entró realmente por Yape/Plin/Izipay/transferencia, para detectar cobros registrados que nunca llegaron al negocio.

#### Criterios de Aceptación

1. THE Sistema SHALL calcular, por cada método digital con movimientos en la caja, el monto esperado a partir de las líneas en `pagos` (misma consolidación que usa el arqueo).
2. THE Sistema SHALL permitir registrar, por método, un único monto **confirmado** (sin referencia, sin captura, sin conteo de operaciones).
3. THE Sistema SHALL calcular y guardar la diferencia por método como `confirmado − esperado`, redondeada a 2 decimales.
4. THE Sistema SHALL NO bloquear el cierre por falta de conciliación.
5. WHEN se cierra la caja, THE Sistema SHALL fijar `cajas.conciliacion_estado` en `conciliada` (todos los métodos con esperado mayor a cero tienen confirmado registrado), `pendiente` (faltan métodos) o `no_aplica` (sin métodos digitales con movimientos).
6. WHERE una caja quedó `pendiente`, THE Sistema SHALL permitir que un usuario con `gestionar-caja` registre la conciliación después del cierre, sin modificar el arqueo de efectivo y dejando registro de auditoría.
7. THE Sistema SHALL impedir modificar una conciliación ya `conciliada`.
8. THE Sistema SHALL conservar el esperado por método como snapshot del momento de la conciliación.

---

### Requisito 4: Diferencia de arqueo en Historial

**User Story:** Como administrador, quiero ver el estado de conciliación y la diferencia de cada caja cerrada en el historial, para detectar faltantes y cajas sin conciliar.

#### Criterios de Aceptación

1. THE Sistema SHALL mostrar en el historial una columna de estado de conciliación (`Conciliada`, `Pendiente`, `No aplica`, `—` para cajas legadas).
2. THE Sistema SHALL permitir filtrar el historial por estado de conciliación.
3. THE Sistema SHALL mantener la columna y el filtro de diferencia existentes.

---

### Requisito 5: Diferencia de arqueo en Reportes

**User Story:** Como administrador, quiero ver en el reporte de caja cuánto se esperaba, cuánto se contó y cuánta diferencia hubo, para revisar el período completo sin abrir caja por caja.

#### Criterios de Aceptación

1. THE Sistema SHALL mostrar por caja cerrada: efectivo esperado, efectivo contado, diferencia y estado de conciliación, tomados del **snapshot guardado** (no recalculados).
2. THE Sistema SHALL mostrar los indicadores: cajas faltantes, cajas sobrantes, cajas cuadradas, cajas pendientes de conciliar y diferencia neta del período.
3. THE Sistema SHALL incluir las mismas columnas en la exportación CSV y en el PDF del reporte de caja.
4. WHERE la caja es legada (sin arqueo), THE Sistema SHALL mostrar `—` y excluirla de los indicadores de diferencia.

---

### Requisito 6: Integridad y auditoría

**User Story:** Como administrador, quiero que cada paso del cierre quede trazado, para poder explicar cualquier descuadre.

#### Criterios de Aceptación

1. THE Sistema SHALL auditar `cerrar caja`, `declarar conteo` y `conciliar caja` con usuario, fecha y valores antes/después.
2. THE Sistema SHALL rechazar cierres cuando no exista caja abierta.
3. THE Sistema SHALL ejecutar el cierre y la conciliación en una transacción con bloqueo de la caja.
4. THE Sistema SHALL validar el conteo y los montos confirmados contra un máximo de 2 decimales y el límite de caja vigente.
5. THE Sistema SHALL NO modificar `efectivo_esperado`, `efectivo_contado`, `diferencia` ni `fecha_arqueo` de una caja ya cerrada.

---

### Requisito 7: Regresión del arqueo existente

**User Story:** Como administrador, quiero que el arqueo de efectivo siga calculándose igual, para no romper lo que ya funciona.

#### Criterios de Aceptación

1. THE Sistema SHALL mantener `efectivo_esperado = monto_inicial + ingresos en efectivo − egresos en efectivo`.
2. THE Sistema SHALL mantener `diferencia = contado − esperado`.
3. THE Sistema SHALL mantener la inmutabilidad del arqueo de una caja cerrada.
4. THE Sistema SHALL mantener la compatibilidad con cajas cerradas antes de este cambio (campos nuevos en `null`).
