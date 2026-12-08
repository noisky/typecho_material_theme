/*!
 * findAndReplaceDOMText
 *
 * 阅读源文件。运行时版本已经合并并压缩到 merge.min.js，模板不应单独加载本文件。
 */
(function (window, document) {
    'use strict';

    var PORTION_MODE_RETAIN = 'retain';
    var PORTION_MODE_FIRST = 'first';
    var doc = document;
    var toString = {}.toString;

    function isArray(value) {
        return toString.call(value) === '[object Array]';
    }

    function escapeRegExp(value) {
        return String(value).replace(/([.*+?^=!:${}()|[\]\/\\])/g, '\\$1');
    }

    /**
     * 支持两种调用方式：
     *
     * findAndReplaceDOMText(node, options)
     * findAndReplaceDOMText(find, node, replacement, captureGroup, filterElements)
     */
    function findAndReplaceDOMText() {
        return replaceViaString.apply(null, arguments)
            || replaceViaNode.apply(null, arguments);
    }

    function replaceViaString(find, node, replacement, captureGroup, filterElements) {
        var replacementIsFunction;
        var finder;

        if (node && !node.nodeType && arguments.length <= 2) {
            return false;
        }

        replacementIsFunction = typeof replacement === 'function';

        if (replacementIsFunction) {
            replacement = (function (callback) {
                return function (portion, match) {
                    return callback(portion.text, match.startIndex);
                };
            }(replacement));
        }

        finder = replaceViaNode(node, {
            find: find,
            wrap: replacementIsFunction ? null : replacement,
            replace: replacementIsFunction ? replacement : '$' + (captureGroup || '&'),
            prepMatch: function (match, index) {
                if (!match[0]) {
                    throw 'findAndReplaceDOMText cannot handle zero-length matches';
                }

                if (captureGroup > 0) {
                    var captured = match[captureGroup];

                    match.index += match[0].indexOf(captured);
                    match[0] = captured;
                }

                match.endIndex = match.index + match[0].length;
                match.startIndex = match.index;
                match.index = index;
                return match;
            },
            filterElements: filterElements
        });

        findAndReplaceDOMText.revert = function () {
            return finder.revert();
        };

        return true;
    }

    function replaceViaNode(node, options) {
        return new Finder(node, options);
    }

    findAndReplaceDOMText.Finder = Finder;

    function Finder(node, options) {
        options.portionMode = options.portionMode || PORTION_MODE_RETAIN;
        this.node = node;
        this.options = options;
        this.prepMatch = options.prepMatch || this.prepMatch;
        this.reverts = [];
        this.matches = this.search();

        if (this.matches.length) {
            this.processMatches();
        }
    }

    Finder.prototype = {
        search: function () {
            var match;
            var index = 0;
            var find = this.options.find;
            var text = this.getAggregateText();
            var matches = [];

            find = typeof find === 'string'
                ? RegExp(escapeRegExp(find), 'g')
                : find;

            if (find.global) {
                while (match = find.exec(text)) {
                    matches.push(this.prepMatch(match, index++));
                }
            } else if (match = text.match(find)) {
                matches.push(this.prepMatch(match, 0));
            }

            return matches;
        },

        prepMatch: function (match, index) {
            if (!match[0]) {
                throw new Error('findAndReplaceDOMText cannot handle zero-length matches');
            }

            match.endIndex = match.index + match[0].length;
            match.startIndex = match.index;
            match.index = index;
            return match;
        },

        getAggregateText: function () {
            var filterElements = this.options.filterElements;

            return aggregateText(this.node);

            function aggregateText(node) {
                var text = '';

                if (node.nodeType === 3) {
                    return node.data;
                }

                if (filterElements && !filterElements(node)) {
                    return '';
                }

                if (node = node.firstChild) {
                    do {
                        text += aggregateText(node);
                    } while (node = node.nextSibling);
                }

                return text;
            }
        },

        processMatches: function () {
            var matches = this.matches;
            var root = this.node;
            var filterElements = this.options.filterElements;
            var startPortion;
            var endPortion;
            var innerPortions = [];
            var currentNode = root;
            var match = matches.shift();
            var currentOffset = 0;
            var portionIndex = 0;

            outer:
            while (true) {
                if (currentNode.nodeType === 3) {
                    if (!endPortion && currentNode.length + currentOffset >= match.endIndex) {
                        endPortion = {
                            node: currentNode,
                            index: portionIndex++,
                            text: currentNode.data.substring(
                                match.startIndex - currentOffset,
                                match.endIndex - currentOffset
                            ),
                            indexInMatch: currentOffset - match.startIndex,
                            indexInNode: match.startIndex - currentOffset,
                            endIndexInNode: match.endIndex - currentOffset,
                            isEnd: true
                        };
                    } else if (startPortion) {
                        innerPortions.push({
                            node: currentNode,
                            index: portionIndex++,
                            text: currentNode.data,
                            indexInMatch: currentOffset - match.startIndex,
                            indexInNode: 0
                        });
                    }

                    if (!startPortion && currentNode.length + currentOffset > match.startIndex) {
                        startPortion = {
                            node: currentNode,
                            index: portionIndex++,
                            indexInMatch: 0,
                            indexInNode: match.startIndex - currentOffset,
                            endIndexInNode: match.endIndex - currentOffset,
                            text: currentNode.data.substring(
                                match.startIndex - currentOffset,
                                match.endIndex - currentOffset
                            )
                        };
                    }

                    currentOffset += currentNode.data.length;
                }

                var isFiltered = currentNode.nodeType === 1
                    && filterElements
                    && !filterElements(currentNode);

                if (startPortion && endPortion) {
                    currentNode = this.replaceMatch(
                        match,
                        startPortion,
                        innerPortions,
                        endPortion
                    );
                    currentOffset -= endPortion.node.data.length - endPortion.endIndexInNode;
                    startPortion = null;
                    endPortion = null;
                    innerPortions = [];
                    match = matches.shift();
                    portionIndex = 0;

                    if (!match) {
                        break;
                    }
                } else if (!isFiltered && (currentNode.firstChild || currentNode.nextSibling)) {
                    currentNode = currentNode.firstChild || currentNode.nextSibling;
                    continue;
                }

                while (true) {
                    if (currentNode.nextSibling) {
                        currentNode = currentNode.nextSibling;
                        break;
                    }

                    if (currentNode.parentNode !== root) {
                        currentNode = currentNode.parentNode;
                    } else {
                        break outer;
                    }
                }
            }
        },

        revert: function () {
            for (var i = this.reverts.length; i--;) {
                this.reverts[i]();
            }

            this.reverts = [];
        },

        prepareReplacementString: function (replacement, portion, match) {
            var portionMode = this.options.portionMode;

            if (portionMode === PORTION_MODE_FIRST && portion.indexInMatch > 0) {
                return '';
            }

            replacement = replacement.replace(/\$(\d+|&|`|')/g, function (placeholder, key) {
                switch (key) {
                    case '&':
                        return match[0];
                    case '`':
                        return match.input.substring(0, match.startIndex);
                    case "'":
                        return match.input.substring(match.endIndex);
                    default:
                        return match[+key];
                }
            });

            if (portionMode === PORTION_MODE_FIRST) {
                return replacement;
            }

            if (portion.isEnd) {
                return replacement.substring(portion.indexInMatch);
            }

            return replacement.substring(
                portion.indexInMatch,
                portion.indexInMatch + portion.text.length
            );
        },

        getPortionReplacementNode: function (portion, match, index) {
            var replacement = this.options.replace || '$&';
            var wrapper = this.options.wrap;

            if (wrapper && wrapper.nodeType) {
                var wrapperContainer = doc.createElement('div');

                wrapperContainer.innerHTML = wrapper.outerHTML
                    || new XMLSerializer().serializeToString(wrapper);
                wrapper = wrapperContainer.firstChild;
            }

            if (typeof replacement === 'function') {
                replacement = replacement(portion, match, index);

                if (replacement && replacement.nodeType) {
                    return replacement;
                }

                return doc.createTextNode(String(replacement));
            }

            var replacementNode = typeof wrapper === 'string'
                ? doc.createElement(wrapper)
                : wrapper;

            replacement = doc.createTextNode(
                this.prepareReplacementString(replacement, portion, match)
            );

            if (!replacementNode) {
                return replacement;
            }

            replacementNode.appendChild(replacement);
            return replacementNode;
        },

        replaceMatch: function (match, startPortion, innerPortions, endPortion) {
            var startNode = startPortion.node;
            var endNode = endPortion.node;
            var prefix;
            var suffix;

            if (startNode === endNode) {
                var node = startNode;

                if (startPortion.indexInNode > 0) {
                    prefix = doc.createTextNode(node.data.substring(0, startPortion.indexInNode));
                    node.parentNode.insertBefore(prefix, node);
                }

                var replacementNode = this.getPortionReplacementNode(endPortion, match);

                node.parentNode.insertBefore(replacementNode, node);

                if (endPortion.endIndexInNode < node.length) {
                    suffix = doc.createTextNode(node.data.substring(endPortion.endIndexInNode));
                    node.parentNode.insertBefore(suffix, node);
                }

                node.parentNode.removeChild(node);
                this.reverts.push(function () {
                    if (prefix === replacementNode.previousSibling) {
                        prefix.parentNode.removeChild(prefix);
                    }

                    if (suffix === replacementNode.nextSibling) {
                        suffix.parentNode.removeChild(suffix);
                    }

                    replacementNode.parentNode.replaceChild(node, replacementNode);
                });

                return replacementNode;
            }

            prefix = doc.createTextNode(startNode.data.substring(0, startPortion.indexInNode));
            suffix = doc.createTextNode(endNode.data.substring(endPortion.endIndexInNode));

            var startReplacement = this.getPortionReplacementNode(startPortion, match);
            var replacementNodes = [];

            for (var i = 0; i < innerPortions.length; i++) {
                var innerPortion = innerPortions[i];
                var innerReplacement = this.getPortionReplacementNode(innerPortion, match);

                innerPortion.node.parentNode.replaceChild(innerReplacement, innerPortion.node);
                this.reverts.push((function (portion, replacement) {
                    return function () {
                        replacement.parentNode.replaceChild(portion.node, replacement);
                    };
                }(innerPortion, innerReplacement)));
                replacementNodes.push(innerReplacement);
            }

            var endReplacement = this.getPortionReplacementNode(endPortion, match);

            startNode.parentNode.insertBefore(prefix, startNode);
            startNode.parentNode.insertBefore(startReplacement, startNode);
            startNode.parentNode.removeChild(startNode);
            endNode.parentNode.insertBefore(endReplacement, endNode);
            endNode.parentNode.insertBefore(suffix, endNode);
            endNode.parentNode.removeChild(endNode);

            this.reverts.push(function () {
                prefix.parentNode.removeChild(prefix);
                startReplacement.parentNode.replaceChild(startNode, startReplacement);
                suffix.parentNode.removeChild(suffix);
                endReplacement.parentNode.replaceChild(endNode, endReplacement);
            });

            return endReplacement;
        }
    };

    window.findAndReplaceDOMText = findAndReplaceDOMText;
}(window, document));
