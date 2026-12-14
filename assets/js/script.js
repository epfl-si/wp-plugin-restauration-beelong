(function ($) {
    'use strict';

    $(function () {
        $('.eprb-menus').each(function () {
            init($(this));
        });
    });

    function init($root) {
        var $tags  = $root.find('.eprb-tags');
        var $rows  = $root.find('.eprb-row');
        var $empty = $root.find('.eprb-empty');

        // One entry per filter. `attr` is the row attribute holding its space-separated keys.
        // mode "any":   the row must have at least one selected key (none selected = no filter)
        // mode "avoid": the row must have none of the selected keys
        var filters = [
            { kind: 'campus',   $el: $root.find('select.select-campus'),   attr: 'data-campus',    mode: 'any' },
            { kind: 'type',     $el: $root.find('select.select-menu'),     attr: 'data-types',     mode: 'any' },
            { kind: 'allergen', $el: $root.find('select.select-allergen'), attr: 'data-allergens', mode: 'avoid' },
            { kind: 'score',    $el: $root.find('select.select-score'),    attr: 'data-nutri',     mode: 'any' },
            { kind: 'eco',      $el: $root.find('select.select-eco'),      attr: 'data-eco',       mode: 'any' }
        ].filter(function (f) {
            return f.$el.length;
        });

        function selected($select) {
            return $select.val() || [];
        }

        function setSelected($select, values) {
            $select.val(values);
            if ($.fn.multipleSelect) {
                $select.multipleSelect('setSelects', values);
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

        function refresh() {
            filterRows();
            renderTags();
        }

        filters.forEach(function (f) {
            f.$el.on('change', refresh);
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
            refresh();
        });

        $tags.on('click', '.eprb-reset', function () {
            filters.forEach(function (f) {
                setSelected(f.$el, []);
            });
            refresh();
        });

        refresh();
    }
})(jQuery);
