FROM node:24-alpine

WORKDIR /app
ENV NG_CLI_ANALYTICS=false

COPY package*.json ./
RUN npm ci

COPY . .

EXPOSE 4200

# Development server, reachable from outside the container. The proxy file forwards /api/* to the
# Flask container by its Compose service name (backend).
CMD ["npm", "start", "--", "--host", "0.0.0.0", "--proxy-config", "proxy.conf.docker.json"]
