(function ($) {
    'use strict';

    $(function () {
        $('.eprb-menus').each(function () {
            init($(this));
        });
    });

    function init($root) {
        var $resto = $root.find('select.select-resto');
        var $types = $root.find('select.select-menu');
        var $tags  = $root.find('.eprb-tags');
        var $rows  = $root.find('.eprb-row');
        var $empty = $root.find('.eprb-empty');

        function selected($select) {
            return $select.length ? ($select.val() || []) : [];
        }

        function setSelected($select, values) {
            if (!$select.length) {
                return;
            }
            $select.val(values);
            if ($.fn.multipleSelect) {
                $select.multipleSelect('setSelects', values);
            }
        }

        function filterRows() {
            var restos = selected($resto);
            var types  = selected($types);
            var shown  = 0;

            $rows.each(function () {
                var $row = $(this);
                var show = true;

                if (restos.length && $.inArray($row.attr('data-restoid'), restos) === -1) {
                    show = false;
                }
                if (show && types.length) {
                    var rowTypes = ($row.attr('data-types') || '').split(' ');
                    show = types.some(function (type) {
                        return rowTypes.indexOf(type) !== -1;
                    });
                }
                $row.toggle(show);
                if (show) {
                    shown++;
                }
            });

            $empty.toggle(shown === 0);
        }

        function addTags($select, kind) {
            var values = selected($select);
            $select.find('option').each(function () {
                if ($.inArray(this.value, values) === -1) {
                    return;
                }
                var $tag = $('<a href="javascript:void(0)" class="tag tag-primary eprb-tag"></a>')
                    .attr('data-kind', kind)
                    .attr('data-value', this.value)
                    .text($(this).text())
                    .append('<span class="remove" tabindex="-1" title="Remove">×</span>');
                $tags.append($tag);
            });
        }

        function renderTags() {
            $tags.find('.eprb-tag').remove();
            addTags($resto, 'resto');
            addTags($types, 'type');
        }

        function refresh() {
            filterRows();
            renderTags();
        }

        $resto.add($types).on('change', refresh);

        $tags.on('click', '.eprb-tag', function () {
            var $tag    = $(this);
            var $select = $tag.attr('data-kind') === 'resto' ? $resto : $types;
            var value   = $tag.attr('data-value');
            setSelected($select, selected($select).filter(function (v) {
                return v !== value;
            }));
            refresh();
        });

        $tags.on('click', '.eprb-reset', function () {
            setSelected($resto, []);
            setSelected($types, []);
            refresh();
        });

        refresh();
    }
})(jQuery);
