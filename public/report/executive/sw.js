/**
 * Welcome to your Workbox-powered service worker!
 *
 * You'll need to register this file in your web app and you should
 * disable HTTP caching for this file too.
 * See https://goo.gl/nhQhGp
 *
 * The rest of the code is auto-generated. Please don't update this file
 * directly; instead, make changes to your Workbox build configuration
 * and re-run your build process.
 * See https://goo.gl/2aRDsh
 */

importScripts("https://storage.googleapis.com/workbox-cdn/releases/3.6.3/workbox-sw.js");

workbox.skipWaiting();
workbox.clientsClaim();

/**
 * The workboxSW.precacheAndRoute() method efficiently caches and responds to
 * requests for URLs in the manifest.
 * See https://goo.gl/S9QRab
 */
self.__precacheManifest = [
  {
    "url": "index.html",
    "revision": "3c3eaee47165bb41c6e1e6c4f42f48c5"
  },
  {
    "url": "scripts/main.9ace165a.js",
    "revision": "9ace165a31e8c8fb25c91b3d83ddcbb3"
  },
  {
    "url": "scripts/main.js",
    "revision": "9ace165a31e8c8fb25c91b3d83ddcbb3"
  },
  {
    "url": "scripts/vendor/modernizr.cbef062f.js",
    "revision": "1c2999f93a49345fb02ac3fb6827e9de"
  },
  {
    "url": "scripts/vendor/modernizr.js",
    "revision": "c429d9f06f3a6c44a5f404a281431e05"
  },
  {
    "url": "styles/main.3f142125.css",
    "revision": "3f1421259e70776c3d25058b7f6db90e"
  },
  {
    "url": "styles/main.css",
    "revision": "3f1421259e70776c3d25058b7f6db90e"
  },
  {
    "url": "sw.433eaade.js",
    "revision": "7c54d766cc2ff16ea25f7ea723abbb11"
  }
].concat(self.__precacheManifest || []);
workbox.precaching.suppressWarnings();
workbox.precaching.precacheAndRoute(self.__precacheManifest, {});

workbox.routing.registerRoute(/\.jpg$/, workbox.strategies.cacheFirst(), 'GET');
