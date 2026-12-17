(function ($) {
    'use strict';

    var STORAGE_KEY = 'restauration_beelong_filters';
    var URL_PREFIX  = 'eprb_'; // ?eprb_campus=epfl&eprb_allergen=gluten,lait-lactose

    // Filters in the URL (shareable link) take priority over the ones remembered in the browser.
    function urlValues(kind) {
        try {
            var raw = new URL(window.location.href).searchParams.get(URL_PREFIX + kind);
            return raw ? raw.split(',').filter(Boolean) : null;
        } catch (e) {
            return null;
        }
    }

    function writeUrl(kind, values) {
        try {
            var url = new URL(window.location.href);
            if (values.length) {
                url.searchParams.set(URL_PREFIX + kind, values.join(','));
            } else {
                url.searchParams.delete(URL_PREFIX + kind);
            }
            window.history.replaceState(window.history.state, '', url.toString());
            // Day tabs keep the filters when switching day.
            $('.eprb-menus .nav-tabs a.nav-link').each(function () {
                var link = new URL(this.href, window.location.href);
                if (values.length) {
                    link.searchParams.set(URL_PREFIX + kind, values.join(','));
                } else {
                    link.searchParams.delete(URL_PREFIX + kind);
                }
                this.href = link.toString();
            });
        } catch (e) {
            /* old browser: no URL sync */
        }
    }

    // localStorage can be missing, full or blocked (private mode): never let it break the page.
    function loadStored() {
        try {
            var data = JSON.parse(window.localStorage.getItem(STORAGE_KEY) || '{}');
            return data && typeof data === 'object' && !Array.isArray(data) ? data : {};
        } catch (e) {
            return {};
        }
    }

    function saveStored(data) {
        try {
            var empty = Object.keys(data).every(function (k) {
                return !data[k].length;
            });
            if (empty) {
                window.localStorage.removeItem(STORAGE_KEY);
            } else {
                window.localStorage.setItem(STORAGE_KEY, JSON.stringify(data));
            }
        } catch (e) {
            /* ignore */
        }
    }

    function init($root) {
        var $tags  = $root.find('.eprb-tags');
        var $rows  = $root.find('.eprb-row');
        var $empty = $root.find('.eprb-empty');

        // One entry per filter. `attr` is the row attribute holding its space-separated keys.
        // mode "any":   the row must have at least one selected key (none selected = no filter)
        // mode "avoid": the row must have none of the selected keys
        var filters = [
            { kind: 'restaurant', $el: $root.find('select.select-restaurant'),  attr: 'data-restaurant',  mode: 'any' },
            { kind: 'campus',     $el: $root.find('select.select-campus'),      attr: 'data-campus',      mode: 'any' },
            { kind: 'type',       $el: $root.find('select.select-menu'),        attr: 'data-types',       mode: 'any' },
            { kind: 'allergen',   $el: $root.find('select.select-allergen'),    attr: 'data-allergens',   mode: 'avoid' },
            { kind: 'score',      $el: $root.find('select.select-score'),       attr: 'data-nutri',       mode: 'any' },
            { kind: 'eco',        $el: $root.find('select.select-eco'),         attr: 'data-eco',         mode: 'any' }
        ].filter(function (f) {
            return f.$el.length;
        });

        function selected($select) {
            return $select.val() || [];
        }

        // Programmatic changes make the multi-select plugin fire "change" events: ignore them
        // (callers refresh explicitly), otherwise a half-restored state would overwrite the stored filters.
        var busy = false;

        function syncMultipleSelectUi($select, values) {
            var $parent = $select.next('.ms-parent');
            if (!$parent.length) {
                return;
            }
            var selectedSet = {};
            (values || []).forEach(function (v) {
                selectedSet[String(v)] = true;
            });

            $parent.find('.ms-drop input[type="checkbox"]').each(function () {
                var checked = Boolean(selectedSet[String(this.value)]);
                this.checked = checked;
                $(this).closest('li').toggleClass('selected', checked);
            });

            var $all = $parent.find('.ms-select-all input[type="checkbox"]');
            if ($all.length) {
                var total = $parent.find('.ms-drop input[type="checkbox"]').length;
                var checkedCount = $parent.find('.ms-drop input[type="checkbox"]:checked').length;
                $all.prop('checked', total > 0 && checkedCount === total);
            }

            var placeholder = $select.attr('data-placeholder') || '';
            var labels = [];
            $select.find('option').each(function () {
                if (selectedSet[String(this.value)]) {
                    labels.push($(this).text());
                }
            });

            var $choiceSpan = $parent.find('.ms-choice > span');
            if ($choiceSpan.length) {
                if (labels.length) {
                    $choiceSpan.removeClass('placeholder').text(labels.join(', '));
                } else {
                    $choiceSpan.addClass('placeholder').text(placeholder);
                }
            }
        }

        function setSelected($select, values) {
            busy = true;
            try {
                $select.val(values);
                if ($.fn.multipleSelect && ($select.data('multipleSelect') || $select.next('.ms-parent').length)) {
                    $select.multipleSelect('setSelects', values);
                }
                syncMultipleSelectUi($select, values);
            } catch (e) {
                /* the plain <select> value is already set */
            } finally {
                busy = false;
            }
        }

        function matches($row, f, values) {
            var present = ($row.attr(f.attr) || '').split(' ').filter(Boolean);
            var hit = values.some(function (v) {
                return present.indexOf(v) !== -1;
            });
            return f.mode === 'avoid' ? !hit : hit;
        }

        function filterRows() {
            var active = filters.map(function (f) {
                return { f: f, values: selected(f.$el) };
            }).filter(function (a) {
                return a.values.length;
            });
            var shown = 0;

            $rows.each(function () {
                var $row = $(this);
                var show = active.every(function (a) {
                    return matches($row, a.f, a.values);
                });
                $row.toggle(show);
                if (show) {
                    shown++;
                }
            });

            $empty.toggle(shown === 0);
        }

        function renderTags() {
            $tags.find('.eprb-tag').remove();
            filters.forEach(function (f) {
                var values = selected(f.$el);
                var prefix = f.$el.attr('data-tag-prefix') || '';
                f.$el.find('option').each(function () {
                    if ($.inArray(this.value, values) === -1) {
                        return;
                    }
                    $('<a href="javascript:void(0)" class="tag tag-primary eprb-tag"></a>')
                        .attr('data-kind', f.kind)
                        .attr('data-value', this.value)
                        .text((prefix ? prefix + ' ' : '') + $(this).text())
                        .append('<span class="remove" tabindex="-1" title="Remove">×</span>')
                        .appendTo($tags);
                });
            });
        }

        // Filters are remembered in the browser: kind => selected keys.
        // Keys that do not exist on today's page (e.g. an allergen nobody serves today) are kept,
        // and kinds that are not on this page (e.g. campus on a single-restaurant page) are untouched.
        var stored = loadStored();

        function optionValues($select) {
            return $select.find('option').map(function () {
                return this.value;
            }).get();
        }

        function persist() {
            filters.forEach(function (f) {
                var available = optionValues(f.$el);
                var hidden = (stored[f.kind] || []).filter(function (v) {
                    return available.indexOf(v) === -1;
                });
                stored[f.kind] = selected(f.$el).concat(hidden);
                writeUrl(f.kind, selected(f.$el));
            });
            saveStored(stored);
        }

        function restore() {
            // A link with filters is an exact state: the remembered filters are not mixed in.
            var fromUrl = filters.some(function (f) {
                return urlValues(f.kind) !== null;
            });
            filters.forEach(function (f) {
                var available = optionValues(f.$el);
                var wanted = fromUrl ? (urlValues(f.kind) || []) : (Array.isArray(stored[f.kind]) ? stored[f.kind] : []);
                var values = wanted.filter(function (v) {
                    return typeof v === 'string' && available.indexOf(v) !== -1;
                });
                if (values.length) {
                    setSelected(f.$el, values);
                }
            });
        }

        function refresh() {
            filterRows();
            renderTags();
        }

        function refreshAndSave() {
            refresh();
            persist();
        }

        filters.forEach(function (f) {
            f.$el.on('change', function () {
                if (!busy) {
                    refreshAndSave();
                }
            });
        });

        // Safety net: some builds of the plugin update the <select> without firing "change".
        $root.on('click', '.ms-drop input, .ms-drop li', function () {
            window.setTimeout(function () {
                if (!busy) {
                    refreshAndSave();
                }
            }, 0);
        });

        $tags.on('click', '.eprb-tag', function () {
            var kind  = $(this).attr('data-kind');
            var value = $(this).attr('data-value');
            filters.forEach(function (f) {
                if (f.kind === kind) {
                    setSelected(f.$el, selected(f.$el).filter(function (v) {
                        return v !== value;
                    }));
                }
            });
            refreshAndSave();
        });

        $tags.on('click', '.eprb-reset', function () {
            filters.forEach(function (f) {
                setSelected(f.$el, []);
                stored[f.kind] = []; // reset also forgets values hidden today
            });
            Object.keys(stored).forEach(function (k) {
                stored[k] = [];
            });
            refreshAndSave();
        });

        restore();
        refresh();

        // If the theme initialises the plugin after this script, show the restored choices in it.
        window.RestaurationBeelongFilters.roots++;

        $(window).on('load', function () {
            filters.forEach(function (f) {
                var values = selected(f.$el);
                if (values.length) {
                    setSelected(f.$el, values);
                }
            });
        });
    }

    $(function () {
        $('.eprb-menus').each(function () {
            init($(this));
        });
    });
})(jQuery);
