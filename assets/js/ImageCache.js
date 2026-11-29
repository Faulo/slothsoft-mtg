const MESSAGE_ERROR = 0;
const MESSAGE_IMAGE_FOUND = 1;
const MESSAGE_STATUS_QUEUE = 2;

import {NS} from "/slothsoft@farah/js/XMLNamespaces";

export default class ImageCache {
    document;
    worker;
    lookupCallbacks = {};
    lookupTimeouts = {};
    lookupResults = {};
    infoElement;

    constructor(document) {
        this.document = document;
        this.infoElement = this.createInfoBox();
        const root = document.body ? document.body : document.documentElement;
        root.appendChild(this.infoElement);
        try {
            this.worker = this.createWorker();
        } catch (e) {
            this.worker = null;
            this.logError(e);
        }
        this.enqueueImageRequests();
    }

    createWorker() {
        const worker = new SharedWorker(
            "/slothsoft@mtg/js/ImageCache.Worker",
            {name: "ImageCache", type: "classic"}
        );
        worker.port.addEventListener(
            "message",
            (eve) => {
                const message = eve.data;
                if (message) {
                    switch (message.type) {
                        case MESSAGE_STATUS_QUEUE:
                            for (let key in message.payload) {
                                const val = "" + message.payload[key];
                                const query = "*[data-imageCache-info = '" + key + "']";
                                const nodeList = this.document.querySelectorAll(query);
                                for (let i = 0; i < nodeList.length; i++) {
                                    if (nodeList[i].textContent !== val) {
                                        nodeList[i].textContent = val;
                                    }
                                }
                            }
                            break;
                        case MESSAGE_ERROR:
                            this.logError(message.payload);
                            break;
                        case MESSAGE_IMAGE_FOUND:
                            this.lookupResults[message.payload.url] = message.payload;
                            this.finishLookup(message.payload);
                            break;
                    }
                }
            },
            false
        );

        const fallBack = (event) => {
            this.logError(event.message || "Image worker failed");
            worker.port.close();
            this.worker = null;
            for (const url of Object.keys(this.lookupCallbacks)) {
                this.finishLookup({url});
            }
        };
        worker.addEventListener("error", fallBack, {once: true});
        worker.port.addEventListener("messageerror", fallBack, {once: true});

        worker.port.start();

        return worker;
    }

    createInfoBox() {
        const infoTemplate = this.document.querySelector("template#imageCache-info");
        if (infoTemplate) {
            const fragment = this.document.importNode(infoTemplate.content, true);
            if (fragment && fragment.firstChild) {
                return fragment.firstChild;
            }
        }
        return this.document.createElementNS(NS.HTML, "pre");
    }

    enqueueImageRequests() {
        const images = this.document.querySelectorAll("img[data-src]");
        const load = (image) => {
            const url = image.getAttribute("data-src");
            image.removeAttribute("data-src");
            this.lookupImage(url, (result) => {
                image.src = result.blobURL || result.url;
            });
        };
        const observer = typeof IntersectionObserver === "function" ? new IntersectionObserver((entries) => {
            for (const entry of entries) {
                if (entry.isIntersecting) {
                    observer.unobserve(entry.target);
                    load(entry.target);
                }
            }
        }, {rootMargin: "200px"}) : null;
        for (const image of images) {
            if (observer && image.getAttribute("loading") === "lazy") {
                observer.observe(image);
            } else {
                load(image);
            }
        }
    }

    lookupImage(source, callback) {
        const address = new URL(source, window.location.href);
        if (address.origin !== window.location.origin || address.pathname.startsWith("//")) {
            this.logError("ImageCache requires a same-origin image URL");
            return;
        }
        const url = address.pathname + address.search;
        if (this.worker) {
            if (this.lookupResults[url]) {
                callback(this.lookupResults[url]);
            } else {
                if (this.lookupCallbacks[url]) {
                    this.lookupCallbacks[url].push(callback);
                } else {
                    this.lookupCallbacks[url] = [callback];
                    this.lookupTimeouts[url] = window.setTimeout(() => this.finishLookup({url}), 15000);
                    this.worker.port.postMessage(url);
                }
            }
        } else {
            callback({url: url});
        }
    }

    finishLookup(result) {
        const url = result.url;
        window.clearTimeout(this.lookupTimeouts[url]);
        delete this.lookupTimeouts[url];
        const callbacks = this.lookupCallbacks[url] || [];
        delete this.lookupCallbacks[url];
        for (const callback of callbacks) {
            callback(result);
        }
    }

    logError(message) {
        console.error(message);
        this.infoElement.appendChild(this.document.createTextNode(message + "\n"));
    }
}

window.imageCache = new ImageCache(window.document);
