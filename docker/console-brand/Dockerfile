# SafariDrop-branded console build.
#
# Identical to console/Dockerfile (which builds against the published npm
# @fleetbase/ember-ui), except the build context is the repo root and the
# locally edited packages/ember-ui is overlaid onto the installed addon after
# `pnpm install`, before `pnpm build`. Upstream's console/Dockerfile and the
# docker-bake release targets are left untouched.
#
# Why: ember-ui compiles all CSS through its own tailwind.config.js
# (packages/ember-ui/lib/postcss-options.js), so brand colors only take
# effect when the branded addon is the one being built.

# ---- Build Stage ----
FROM node:22.22.0-alpine3.22 AS builder

WORKDIR /console

RUN mkdir -p ~/.pnpm
ENV PNPM_HOME=/root/.pnpm

ARG ENVIRONMENT=production

ARG DISABLE_FLEETBASE_ATTRIBUTION=false
ENV DISABLE_FLEETBASE_ATTRIBUTION=$DISABLE_FLEETBASE_ATTRIBUTION

ENV PATH=/root/.pnpm/bin:$PATH
ENV FLEETBASE_HOST_MODULES=1

COPY console/package.json console/pnpm-lock.yaml console/pnpm-workspace.yaml ./
COPY console/.npmr[c] ./

RUN npm install -g ember-cli pnpm@11.0.9
RUN apk update && apk add git openssh-client
RUN mkdir -p -m 0600 ~/.ssh && ssh-keyscan github.com >> ~/.ssh/known_hosts

RUN pnpm install --frozen-lockfile

COPY console .

# SafariDrop brand overlay: replace the published ember-ui package contents
# with the locally branded one (signal-red palette in tailwind.config.js and
# chat.css), preserving pnpm's nested dependency symlinks by merging into
# the resolved install target.
COPY packages/ember-ui /ember-ui-brand
RUN rm -rf /ember-ui-brand/node_modules && \
    TARGET=$(node -e "console.log(require('fs').realpathSync('node_modules/@fleetbase/ember-ui'))") && \
    cp -a /ember-ui-brand/. "$TARGET"/ && \
    echo "SafariDrop ember-ui overlay applied to $TARGET" && \
    grep -q "D61F26" "$TARGET/tailwind.config.js"

# SafariDrop: same overlay for the retained engines, whose published npm
# packages still carry upstream blue hard-coded styles.
COPY packages/fleetops /brand-fleetops
RUN rm -rf /brand-fleetops/node_modules && \
    TARGET=$(node -e "console.log(require('fs').realpathSync('node_modules/@fleetbase/fleetops-engine'))") && \
    cp -a /brand-fleetops/. "$TARGET"/ && \
    grep -q "D61F26" "$TARGET/addon/styles/fleetops-engine.css" && echo "SafariDrop fleetops overlay applied"

COPY packages/customer-portal /brand-customer-portal
RUN rm -rf /brand-customer-portal/node_modules && \
    TARGET=$(node -e "console.log(require('fs').realpathSync('node_modules/@fleetbase/customer-portal-engine'))") && \
    cp -a /brand-customer-portal/. "$TARGET"/ && \
    grep -q "D61F26" "$TARGET/addon/styles/customer-portal-engine.css" && echo "SafariDrop customer-portal overlay applied"

COPY packages/ledger /brand-ledger
RUN rm -rf /brand-ledger/node_modules && \
    TARGET=$(node -e "console.log(require('fs').realpathSync('node_modules/@fleetbase/ledger-engine'))") && \
    cp -a /brand-ledger/. "$TARGET"/ && \
    grep -q "B61A20" "$TARGET/addon/styles/ledger-engine.css" && echo "SafariDrop ledger overlay applied"

COPY packages/iam-engine /brand-iam
RUN rm -rf /brand-iam/node_modules && \
    TARGET=$(node -e "console.log(require('fs').realpathSync('node_modules/@fleetbase/iam-engine'))") && \
    cp -a /brand-iam/. "$TARGET"/ && \
    grep -q "B61A20" "$TARGET/addon/styles/iam-engine.css" && echo "SafariDrop iam overlay applied"

RUN pnpm build --environment $ENVIRONMENT

# ---- Serve Stage ----
FROM nginx:alpine

COPY --from=builder /console/dist /usr/share/nginx/html

EXPOSE 4200

COPY console/nginx.conf /etc/nginx/conf.d/default.conf

CMD ["nginx", "-g", "daemon off;"]
