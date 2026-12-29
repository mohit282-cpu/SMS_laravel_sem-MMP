(function ($) {
    'use strict';

    function initSmartSelect($el) {
        if (!$el.length || !$.fn.select2) {
            return;
        }

        var searchUrl = window.SMS_SEARCH_PEOPLE_URL || '/ajax/search-people';
        var searchType = $el.data('smart-search') || 'student';
        var placeholder = $el.data('placeholder') || 'Type to search...';
        var classFilterSelector = $el.data('class-filter') || '';
        var staticClassId = $el.data('class-id') || '';
        var $modalParent = $el.closest('.modal');

        if ($el.hasClass('select2-hidden-accessible')) {
            $el.select2('destroy');
        }

        var activeXhr = null;
        var activeAbortController = null;

        var options = {
            width: '100%',
            placeholder: placeholder,
            allowClear: !$el.prop('required') && !$el.prop('multiple'),
            minimumInputLength: 0,
            ajax: {
                url: searchUrl,
                dataType: 'json',
                delay: 300,
                cache: true,
                transport: function (params, success, failure) {
                    if (activeAbortController && typeof activeAbortController.abort === 'function') {
                        activeAbortController.abort();
                    }
                    if (activeXhr && typeof activeXhr.abort === 'function') {
                        activeXhr.abort();
                    }

                    activeAbortController = typeof AbortController === 'function' ? new AbortController() : null;
                    var request = $.ajax(params);
                    activeXhr = request;

                    if (activeAbortController) {
                        activeAbortController.signal.addEventListener('abort', function () {
                            if (request && request.readyState !== 4 && typeof request.abort === 'function') {
                                request.abort();
                            }
                        });
                    }

                    request.then(success);
                    request.fail(function (jqXHR, textStatus, errorThrown) {
                        if (textStatus === 'abort') {
                            return;
                        }
                        failure(jqXHR, textStatus, errorThrown);
                    });

                    return request;
                },
                data: function (params) {
                    var payload = {
                        type: searchType,
                        q: params.term || '',
                        page: params.page || 1
                    };
                    if (classFilterSelector) {
                        var classVal = $(classFilterSelector).val();
                        if (classVal) {
                            payload.class_id = classVal;
                        }
                    } else if (staticClassId) {
                        payload.class_id = staticClassId;
                    }
                    return payload;
                },
                processResults: function (data, params) {
                    params.page = params.page || 1;
                    return {
                        results: (data && data.results) ? data.results : [],
                        pagination: {
                            more: !!(data && data.pagination && data.pagination.more)
                        }
                    };
                }
            }
        };

        if ($modalParent.length) {
            options.dropdownParent = $modalParent;
        }

        $el.select2(options);
    }

    window.initSmsSmartSearch = function (root) {
        var $scope = root ? $(root) : $(document);
        $scope.find('select[data-smart-search]').each(function () {
            initSmartSelect($(this));
        });
    };

    $(function () {
        window.initSmsSmartSearch(document);
    });
})(jQuery);
