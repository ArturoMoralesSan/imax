export type HttpError = { status: number; message: string | null; errors: Record<string, string[]> };

const xsrf = () => decodeURIComponent(document.cookie.match(/XSRF-TOKEN=([^;]+)/)?.[1] ?? '');

/** Petición JSON. Si el servidor responde con error, lanza un HttpError. */
export const http = async <T>(url: string, body?: unknown): Promise<T> => {
    const response = await fetch(url, {
        method: body === undefined ? 'GET' : 'POST',
        headers: {
            Accept: 'application/json',
            ...(body === undefined ? {} : { 'Content-Type': 'application/json', 'X-XSRF-TOKEN': xsrf() }),
        },
        body: body === undefined ? undefined : JSON.stringify(body),
    });
    const data = await response.json().catch(() => ({}));

    if (!response.ok) {
        throw { status: response.status, message: data.message ?? null, errors: data.errors ?? {} } satisfies HttpError;
    }

    return data as T;
};
