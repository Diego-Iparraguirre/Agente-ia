# n8n for the academic demo. Database and workflows are prepared while building,
# so it wakes up quickly; the credentials are built on every start from the
# Railway variables and are never part of the image.
FROM n8nio/n8n:2.48.4
USER root
RUN mkdir -p /demo/datos && chown -R node:node /demo
USER node
ENV N8N_USER_FOLDER=/demo/datos
COPY --chown=node:node flujos /demo/flujos
COPY --chown=node:node credenciales.js inicio.sh /demo/
# Publishing requires the credentials to exist, so empty ones are created here and
# replaced on start. The settings file holds the throwaway key of this step.
RUN export N8N_ENCRYPTION_KEY=solo-construccion \
    && node /demo/credenciales.js /tmp/vacias.json \
    && n8n import:credentials --input=/tmp/vacias.json \
    && n8n import:workflow --separate --input=/demo/flujos \
    && for id in demoAsistente001 demoLecturaCv001 demoLinkedin0001; do n8n publish:workflow --id="$id" || exit 1; done \
    && rm -f /demo/datos/.n8n/config
ENTRYPOINT ["sh", "/demo/inicio.sh"]
