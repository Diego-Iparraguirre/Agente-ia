// Writes the n8n credentials file from COHERE_API_KEY and TAVILY_API_KEY.
const fs = require('fs');

const clave = (nombre) => {
    const valor = (process.env[nombre] || '').trim();

    if (!valor) {
        console.warn(`Falta la variable ${nombre}: los flujos que la usan van a fallar.`);
    }

    return valor || 'sin-configurar';
};

fs.writeFileSync(process.argv[2], JSON.stringify([
    { id: 'demoCohere000001', name: 'Cohere', type: 'cohereApi', data: { apiKey: clave('COHERE_API_KEY') } },
    {
        id: 'demoTavily000001',
        name: 'Tavily',
        type: 'httpHeaderAuth',
        data: { name: 'Authorization', value: `Bearer ${clave('TAVILY_API_KEY').replace(/^Bearer\s+/i, '')}` },
    },
]), { mode: 0o600 });
