# ==============================================================================
# WE CONSTRUCTION FRONTEND DOCKERFILE (NUXT 3 SSR & DEV SUPPORT)
# ==============================================================================
FROM node:20-alpine AS base

WORKDIR /app

# Enable Corepack for yarn / pnpm
RUN corepack enable && apk add --no-cache curl bash

# Dependencies
FROM base AS dependencies
WORKDIR /app
COPY frontend/package.json ./
RUN yarn install --network-timeout 100000

# Builder
FROM base AS builder
WORKDIR /app
COPY --from=dependencies /app/node_modules ./node_modules
COPY frontend ./

ARG NUXT_PUBLIC_API_BASE=http://localhost/api/v1
ENV NUXT_PUBLIC_API_BASE=${NUXT_PUBLIC_API_BASE}
ENV NODE_ENV=production

RUN yarn build

# Production Runner
FROM base AS runner
WORKDIR /app
ENV NODE_ENV=production
ENV PORT=3000
ENV HOST=0.0.0.0

COPY --from=builder /app/.output ./.output

EXPOSE 3000

CMD ["node", ".output/server/index.mjs"]
