/* helpers para peticiones JSON del navegador */
/* no se usa axios: el token CSRF se manda a mano. */

/**
 * lee el CSRF del meta tag en app.blade.php *
 */
export function csrfToken(): string {
    return (
        document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')
            ?.content ?? ''
    );
}

/* POST JSON con CSRF. Si falla, lanza un Error con el mensaje del servidor */
export async function postJson<T>(url: string, body?: unknown): Promise<T> {
    // traemos la respuesta, independientemente si es un error o no, el hecho de que el servidor haya contestado es un éxito para fetch.
    const response = await fetch(url, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
            'X-CSRF-TOKEN': csrfToken(),
        },
        body: body === undefined ? undefined : JSON.stringify(body),
    });

    //"convertimos el 4xx/5xx en excepción, usando el mensaje del body para que el usuario vea el motivo real".
    if (!response.ok) {
        const payload = (await response.json().catch(() => null)) as {
            error?: string;
            message?: string;
        } | null;

        throw new Error(
            payload?.error ?? payload?.message ?? `HTTP ${response.status}`,
        );
    }

    return (await response.json()) as T;
}
