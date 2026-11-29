// Feature: compras-ux-detalle
// Property tests for the product picker helpers
// Uses fast-check for property-based testing (150 iterations)

import { describe, it, expect } from 'vitest';
import * as fc from 'fast-check';
import {
    MIN_CARACTERES,
    normalizarTexto,
    filtrarProductos,
    siguienteIndice,
    agregarProductoAItems,
    reemplazarProductoEnItems,
} from '../../../resources/js/compras/productos-picker.js';

const productoArb = fc.record({
    id: fc.integer({ min: 1, max: 1000 }),
    nombre: fc.string({ minLength: 1, maxLength: 40 }),
    precio_compra: fc.float({ min: 0, max: 5000, noNaN: true, noDefaultInfinity: true }),
    stock: fc.integer({ min: 0, max: 1000 }),
});

/** Líneas con producto_id único (el backend exige `distinct`). */
const itemsUnicosArb = fc
    .uniqueArray(fc.integer({ min: 1, max: 500 }), { maxLength: 6 })
    .map((ids) =>
        ids.map((id, indice) => ({
            producto_id: id,
            nombre: `Producto ${id}`,
            cantidad: 1 + (indice % 5),
            costo_unitario: 1 + indice,
            subtotal: (1 + (indice % 5)) * (1 + indice),
            destino: 'comercial',
        }))
    );

describe('compras/productos-picker.js - Property tests', () => {
    // Property 1: la búsqueda es insensible a mayúsculas y tildes
    it('Property 1: filtrarProductos ignora mayúsculas y tildes', () => {
        const productos = [
            { id: 1, nombre: 'Aceite Sintético 20W-50' },
            { id: 2, nombre: 'Filtro de aire' },
            { id: 3, nombre: 'Líquido de frenos' },
        ];

        expect(filtrarProductos(productos, 'ACEITE')).toHaveLength(1);
        expect(filtrarProductos(productos, 'sintetico')).toHaveLength(1);
        expect(filtrarProductos(productos, 'LIQUIDO')).toHaveLength(1);
        expect(filtrarProductos(productos, 'filtro')).toHaveLength(1);
        expect(filtrarProductos(productos, 'zzz')).toHaveLength(0);
    });

    // Property 2: todo resultado contiene el término normalizado
    it('Property 2: todo resultado contiene el término buscado', () => {
        fc.assert(
            fc.property(fc.array(productoArb, { maxLength: 40 }), fc.string({ maxLength: 12 }), (productos, termino) => {
                const consulta = normalizarTexto(termino);
                const resultados = filtrarProductos(productos, termino);

                if (consulta.length < MIN_CARACTERES) {
                    expect(resultados).toHaveLength(0);
                    return;
                }

                resultados.forEach((producto) => {
                    expect(normalizarTexto(producto.nombre).includes(consulta)).toBe(true);
                });
            }),
            { numRuns: 150 }
        );
    });

    // Property 3: la búsqueda nunca devuelve más resultados que el límite
    it('Property 3: filtrarProductos respeta el límite de resultados', () => {
        fc.assert(
            fc.property(
                fc.array(productoArb, { minLength: 1, maxLength: 60 }),
                fc.string({ minLength: MIN_CARACTERES, maxLength: 6 }),
                fc.integer({ min: 1, max: 10 }),
                (productos, termino, limite) => {
                    const resultados = filtrarProductos(productos, termino, limite);
                    expect(resultados.length).toBeLessThanOrEqual(limite);
                }
            ),
            { numRuns: 150 }
        );
    });

    // Property 4: agregar nunca duplica un producto ya presente
    it('Property 4: agregarProductoAItems no duplica líneas del mismo producto', () => {
        fc.assert(
            fc.property(itemsUnicosArb, productoArb, (items, producto) => {
                const { items: resultado } = agregarProductoAItems(items, producto);
                const ids = resultado.map((item) => String(item.producto_id));

                expect(new Set(ids).size).toBe(ids.length);
            }),
            { numRuns: 150 }
        );
    });

    // Property 5: si el producto ya existe, suma la cantidad sin agregar filas
    it('Property 5: agregar un producto existente acumula la cantidad', () => {
        fc.assert(
            fc.property(
                itemsUnicosArb.filter((items) => items.length > 0),
                fc.integer({ min: 1, max: 10 }),
                (items, cantidad) => {
                    const existente = items[0];
                    const resultado = agregarProductoAItems(
                        items,
                        { id: existente.producto_id, nombre: existente.nombre, precio_compra: 99 },
                        cantidad
                    );

                    expect(resultado.accion).toBe('incrementado');
                    expect(resultado.items).toHaveLength(items.length);
                    expect(resultado.items[0].cantidad).toBe(existente.cantidad + cantidad);
                    expect(resultado.items[0].subtotal).toBeCloseTo(
                        (existente.cantidad + cantidad) * existente.costo_unitario,
                        2
                    );
                }
            ),
            { numRuns: 150 }
        );
    });

    // Property 6: agregar un producto nuevo lo deja al final con su costo
    it('Property 6: agregar un producto nuevo usa el precio de compra como costo', () => {
        fc.assert(
            fc.property(itemsUnicosArb, productoArb, (items, producto) => {
                const nuevo = !items.some((item) => String(item.producto_id) === String(producto.id));
                const resultado = agregarProductoAItems(items, producto);

                if (nuevo) {
                    expect(resultado.accion).toBe('agregado');
                    expect(resultado.items).toHaveLength(items.length + 1);
                    const agregado = resultado.items[resultado.items.length - 1];
                    expect(String(agregado.producto_id)).toBe(String(producto.id));
                    expect(agregado.costo_unitario).toBeCloseTo(
                        Math.round((Number(producto.precio_compra) || 0) * 100) / 100,
                        2
                    );
                    expect(agregado.subtotal).toBeCloseTo(agregado.cantidad * agregado.costo_unitario, 2);
                }
            }),
            { numRuns: 150 }
        );
    });

    // Property 7: las funciones no mutan el arreglo recibido
    it('Property 7: agregarProductoAItems no muta el arreglo original', () => {
        fc.assert(
            fc.property(itemsUnicosArb, productoArb, (items, producto) => {
                const copia = items.map((item) => ({ ...item }));
                agregarProductoAItems(items, producto);
                expect(items).toEqual(copia);
            }),
            { numRuns: 150 }
        );
    });

    // Property 8: reemplazar conserva cantidad y destino y no duplica productos
    it('Property 8: reemplazarProductoEnItems mantiene una línea por producto', () => {
        fc.assert(
            fc.property(itemsUnicosArb, fc.nat({ max: 5 }), productoArb, (items, posicion, producto) => {
                const indice = items.length ? posicion % items.length : 0;
                const original = items[indice];
                const resultado = reemplazarProductoEnItems(items, indice, producto);
                const ids = resultado.items.map((item) => String(item.producto_id));

                expect(new Set(ids).size).toBe(ids.length);
                expect(resultado.items).toHaveLength(
                    items.some((item, i) => i !== indice && String(item.producto_id) === String(producto.id))
                        ? Math.max(0, items.length - 1)
                        : items.length
                );

                if (resultado.accion === 'reemplazado' && original) {
                    expect(resultado.items[indice].cantidad).toBe(original.cantidad);
                    expect(resultado.items[indice].destino).toBe(original.destino || 'comercial');
                }
            }),
            { numRuns: 150 }
        );
    });

    // Property 9: reemplazar un producto por sí mismo no cambia la línea
    it('Property 9: reemplazar por el mismo producto conserva la línea', () => {
        fc.assert(
            fc.property(
                itemsUnicosArb.filter((items) => items.length > 0),
                fc.nat({ max: 5 }),
                (items, posicion) => {
                    const indice = posicion % items.length;
                    const original = items[indice];
                    const resultado = reemplazarProductoEnItems(items, indice, {
                        id: original.producto_id,
                        nombre: original.nombre,
                        precio_compra: 100,
                    });

                    expect(resultado.items).toHaveLength(items.length);
                    expect(resultado.items[indice].producto_id).toBe(original.producto_id);
                    expect(resultado.items[indice].cantidad).toBe(original.cantidad);
                }
            ),
            { numRuns: 150 }
        );
    });

    // Property 10: la navegación con flechas siempre cae dentro de la lista
    it('Property 10: siguienteIndice devuelve un índice válido', () => {
        fc.assert(
            fc.property(
                fc.integer({ min: 1, max: 50 }),
                fc.integer({ min: -1000, max: 1000 }),
                fc.constantFrom(-1, 1),
                (total, actual, paso) => {
                    const indice = siguienteIndice(actual, total, paso);
                    expect(indice).toBeGreaterThanOrEqual(0);
                    expect(indice).toBeLessThan(total);
                }
            ),
            { numRuns: 150 }
        );
    });

    // Property 11: desde "ninguno", bajar siempre empieza en la primera opción
    it('Property 11: desde -1, ArrowDown empieza en la primera opción', () => {
        fc.assert(
            fc.property(fc.integer({ min: 1, max: 50 }), (total) => {
                expect(siguienteIndice(-1, total, 1)).toBe(0);
                expect(siguienteIndice(-1, total, -1)).toBe(total - 1);
            }),
            { numRuns: 150 }
        );
    });

    // Property 12: n bajadas recorren la lista y vuelven al inicio
    it('Property 12: la navegación circular vuelve a la primera opción', () => {
        fc.assert(
            fc.property(fc.integer({ min: 1, max: 30 }), (total) => {
                let indice = 0;
                for (let i = 0; i < total; i++) {
                    indice = siguienteIndice(indice, total, 1);
                }
                expect(indice).toBe(0);
            }),
            { numRuns: 150 }
        );
    });
});
