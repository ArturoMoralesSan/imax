/** Cortes redondos para el eje de una gráfica: 1, 2, 2.5, 5 o 10 por una potencia de diez. */
export const niceTicks = (values: number[], parts = 4, integer = false): number[] => {
    // Sin datos, una escala de ejemplo para que el eje no quede en centavos.
    const max = Math.max(...values, 0) || (integer ? 4 : 1000);
    const power = 10 ** Math.floor(Math.log10(max / parts));
    let step = ([1, 2, 2.5, 5, 10].find((m) => m * power * parts >= max) ?? 10) * power;

    if (integer) {
        step = Math.max(1, Math.ceil(step));
    }

    return Array.from({ length: Math.ceil(max / step) + 1 }, (_, i) => i * step);
};
