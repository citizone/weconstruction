# ==============================================================================
# WE CONSTRUCTION FRONTEND DOCKERFILE (NUXT 3 SSR & DEV SUPPORT)
# ==============================================================================
FROM node:22-alpine AS base

WORKDIR /app

# Enable Corepack for yarn / pnpm
RUN corepack enable && apk add --no-cache curl bash

# Dependencies
FROM base AS dependencies
WORKDIR /app
COPY frontend/package.json ./
RUN yarn install --network-timeout 100000 --ignore-engines

# Builder
FROM base AS builder
WORKDIR /app
COPY --from=dependencies /app/node_modules ./node_modules
COPY frontend ./

ARG NUXT_PUBLIC_API_BASE=https://api.wecons.vn/api/v1
ARG NUXT_PUBLIC_ADMIN_URL=https://admin.wecons.vn
ARG NUXT_PUBLIC_SITE_URL=https://wecons.vn
ARG NUXT_PUBLIC_SITE_NAME="WE Construction"
ARG NUXT_PUBLIC_MENU_SLUG=main-menu
ARG NUXT_PUBLIC_GTAG_ID=G-XG637E91YR
ARG KEY_API=NhNtFVfBbYu0LHeRQKj8W0NyE9bZSTz7

ENV NUXT_PUBLIC_API_BASE=${NUXT_PUBLIC_API_BASE}
ENV NUXT_PUBLIC_ADMIN_URL=${NUXT_PUBLIC_ADMIN_URL}
ENV NUXT_PUBLIC_SITE_URL=${NUXT_PUBLIC_SITE_URL}
ENV NUXT_PUBLIC_SITE_NAME=${NUXT_PUBLIC_SITE_NAME}
ENV NUXT_PUBLIC_MENU_SLUG=${NUXT_PUBLIC_MENU_SLUG}
ENV NUXT_PUBLIC_GTAG_ID=${NUXT_PUBLIC_GTAG_ID}
ENV KEY_API=${KEY_API}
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
