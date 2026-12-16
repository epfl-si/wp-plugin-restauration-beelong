SHELL := /bin/bash

# Script's variables
PROJECT_NAME    := $(shell basename $(CURDIR))
VERSION         := $(shell grep '* Version:' $(PROJECT_NAME).php | awk '{print $$3}')
REPO_OWNER_NAME := $(shell git config --get user.name)
REPO_OWNER_EMAIL:= $(shell git config --get user.email)

# Translations
I18N_DIR := languages
POT      := $(I18N_DIR)/$(PROJECT_NAME).pot
# Locales created if their .po is missing. Every .po already in $(I18N_DIR) is handled too,
# so adding a language is: make pot LOCALES="fr_FR en_US de_DE"
LOCALES  ?= fr_FR en_US
# Files scanned for translatable keys: t('key'), I18n::t('key'), self::t('key'),
# error('key') (shortcode errors) and I18n::n('key') (keys translated later).
SOURCES  := $(shell find . -name '*.php' -not -path './languages/*' -not -path './vendor/*' | sort)

.PHONY: help
## Print this help (see <https://gist.github.com/klmr/575726c7e05d8780505a> for explanation)
help:
	@echo "$$(tput bold)Available rules (alphabetical order):$$(tput sgr0)";sed -ne"/^## /{h;s/.*//;:d" -e"H;n;s/^## //;td" -e"s/:.*//;G;s/\\n## /---/;s/\\n/ /g;p;}" ${MAKEFILE_LIST}|LC_ALL='C' sort -f |awk -F --- -v n=$$(tput cols) -v i=20 -v a="$$(tput setaf 6)" -v z="$$(tput sgr0)" '{printf"%s%*s%s ",a,-i,$$1,z;m=split($$2,w," ");l=n-i;for(j=1;j<=m;j++){l-=length(w[j])+1;if(l<= 0){l=n-i-length(w[j])-1;printf"\n%*s ",-i," ";}printf"%s ",w[j];}printf"\n";}'

## Print the scipt's variables
test:
	@echo "PROJECT_NAME:     ${PROJECT_NAME}"
	@echo "VERSION:          ${VERSION}"
	@echo "REPO_OWNER_NAME:  ${REPO_OWNER_NAME}"
	@echo "REPO_OWNER_EMAIL: ${REPO_OWNER_EMAIL}"

check-gettext:
	@for cmd in xgettext msgmerge msginit msgfmt; do \
		type $$cmd > /dev/null 2>&1 || { echo >&2 "Please install gettext ($$cmd not found). Aborting."; exit 1; }; \
	done

check-wp:
	@type wp > /dev/null 2>&1 || { echo >&2 "Please install wp-cli (https://wp-cli.org/#installing). Aborting."; exit 1; }

.PHONY: pot
## (Re)Generate the pot and mo files for translations
pot: check-gettext
	@mkdir -p $(I18N_DIR)
	xgettext --language=PHP --from-code=UTF-8 \
		--keyword=t:1 --keyword=n:1 --keyword=error:1 \
		--package-name="$(PROJECT_NAME)" --package-version="$(VERSION)" \
		--msgid-bugs-address="$(REPO_OWNER_EMAIL)" \
		--no-location \
		--output=$(POT) $(SOURCES)
	@for locale in $(LOCALES); do \
		po="$(I18N_DIR)/$(PROJECT_NAME)-$$locale.po"; \
		if [ ! -f "$$po" ]; then \
			msginit --no-translator --input=$(POT) --locale=$$locale --output-file="$$po"; \
		fi; \
	done
	@for po in $(I18N_DIR)/$(PROJECT_NAME)-*.po; do \
		[ -e "$$po" ] || continue; \
		sed -i.bak -e '/Project-Id-Version:/c "Project-Id-Version: $(PROJECT_NAME) $(VERSION)\\n"' \
			-e '/Last-Translator:/c "Last-Translator: $(REPO_OWNER_NAME) <$(REPO_OWNER_EMAIL)>\\n"' "$$po" && rm -f "$$po.bak"; \
		msgmerge --update --backup=none "$$po" $(POT); \
		msgfmt --output-file="$${po%.po}.mo" "$$po"; \
	done
