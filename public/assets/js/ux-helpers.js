(function (window) {
    'use strict';

    /**
     * Debounce helper for search inputs & filter handlers.
     */
    window.smsDebounce = function (fn, delayMs) {
        var timer = null;
        var wait = typeof delayMs === 'number' ? delayMs : 300;
        return function () {
            var context = this;
            var args = arguments;
            clearTimeout(timer);
            timer = setTimeout(function () {
                fn.apply(context, args);
            }, wait);
        };
    };

    /**
     * Create a debounced fetch wrapper with automatic AbortController cancellation
     * so rapid keystrokes never race or trigger redundant requests.
     */
    window.smsCreateAbortableSearch = function (handler, delayMs) {
        var controller = null;
        return window.smsDebounce(function (query) {
            if (controller && typeof controller.abort === 'function') {
                controller.abort();
            }
            controller = typeof AbortController === 'function' ? new AbortController() : null;
            return handler(query, controller ? controller.signal : undefined);
        }, delayMs || 300);
    };

    /**
     * Optimistic UI helper with automatic rollback and optional error callback
     * when a low-risk mutation request (toggle, bookmark, like) fails.
     *
     * @param {Object} options
     * @param {Function} options.apply       Apply optimistic UI state immediately
     * @param {Function} options.request     Return a Promise for the server mutation
     * @param {Function} options.rollback    Revert UI state if request rejects
     * @param {Function} [options.onSuccess] Optional callback with response data
     * @param {Function} [options.onError]   Optional callback with error
     */
    window.smsOptimisticAction = function (options) {
        if (!options || typeof options.apply !== 'function' || typeof options.request !== 'function') {
            return Promise.reject(new Error('Invalid optimistic action configuration'));
        }

        options.apply();

        return Promise.resolve()
            .then(function () {
                return options.request();
            })
            .then(function (data) {
                if (typeof options.onSuccess === 'function') {
                    options.onSuccess(data);
                }
                return data;
            })
            .catch(function (err) {
                if (typeof options.rollback === 'function') {
                    options.rollback(err);
                }
                if (typeof options.onError === 'function') {
                    options.onError(err);
                }
                throw err;
            });
    };
})(window);
