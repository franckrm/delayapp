/** POST em JSON com o cookie CSRF do Laravel. Lança Error com mensagem exibível. */
export async function postJson<T>(url: string, body: unknown): Promise<T> {
    const token = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]*)/)?.[1] ?? '';

    const response = await fetch(url, {
        method: 'POST',
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-XSRF-TOKEN': decodeURIComponent(token),
        },
        body: JSON.stringify(body),
    }).catch(() => {
        throw new Error('Sem conexão com o servidor. Tente novamente.');
    });

    if (response.ok) return response.json();

    switch (response.status) {
        case 401:
        case 419:
            throw new Error('Sua sessão expirou. Recarregue a página e entre novamente.');
        case 404:
            throw new Error('Esta questão não está mais disponível.');
        case 429:
            throw new Error('Muitas respostas em sequência. Aguarde um minuto.');
        default:
            throw new Error('Não foi possível registrar a resposta. Tente novamente.');
    }
}
