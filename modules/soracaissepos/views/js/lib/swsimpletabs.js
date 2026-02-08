/**
 * @version 3.0.0
 * @Author RENOIS Sylvain
 * @copyright 2012-2024 Sora Websoft SARL
 * @license   Copyright (c) SARL Sora Websoft
 */
var SwSimpleTabs = {
    sbCurrentNavClass: "selected",
    sbCurrentTabClass: "currentTab",
    //sbContainerClass: "Tabs",
    //sbNavClass: "TabsNavigation",
    //sbContentClass: "TabsContent",
    // sbCookieName: "TabsCookie",
    sbContainerTagName: "ul",
    // sbCookieDays: 1,
    init: function(prefix, containerTagName, cookieDays) {

        if (typeof (prefix) == 'undefined') {
            return false;
        }

        if (prefix.length == 0) {
            return false;
        }

        if (typeof (containerTagName) != 'undefined') {
            if (containerTagName.length > 0) {
                SwSimpleTabs.sbContainerTagName = containerTagName;
            }
        }

        if (typeof (cookieDays) == 'undefined') {

            cookieDays = 0;
            //if (cookieDays.length > 0) {
            // SwSimpleTabs.sbCookieDays = parseInt(cookieDays);
            //}
        }

        //SwSimpleTabs.sbContainerClass = prefix + "Tabs";
        //SwSimpleTabs.sbNavClass = prefix + "TabsNavigation";
        //SwSimpleTabs.sbContentClass = prefix + "TabsContent";
        // SwSimpleTabs.sbCookieName = prefix + "TabsCookie";

        if (!document.getElementsByTagName) {
            return false;
        }

        if (!document.getElementById) {
            return false;
        }

        var containerDiv = document.getElementsByClassName(prefix + "Tabs");
        for (var i = 0; i < containerDiv.length; i++) {

            // Navigation
            var ul = containerDiv[i].getElementsByTagName(SwSimpleTabs.sbContainerTagName);
            for (var j = 0; j < ul.length; j++) {

                if (ul[j].classList.contains(prefix + "TabsNavigation")) {

                    var a = ul[j].getElementsByTagName("a");
                    for (var k = 0; k < a.length; k++) {

                        var containerDivId = k;
                        a[k].setAttribute("data-idt", containerDivId);
                        // get current
                        if (SwSimpleTabs.readCookie(prefix + "TabsCookie")) {

                            var cookieElements = SwSimpleTabs.readCookie(prefix + "TabsCookie").split("_");
                            var curTabCont = cookieElements[1];
                            if (curTabCont == containerDivId) {
                                a[k].className = SwSimpleTabs.sbCurrentNavClass;
                            } else {

                                if (typeof (cookieElements[2]) != 'undefined') {
                                    if ((" " + a[k].parentElement.className + " ").replace(/[\n\t]/g, " ").indexOf(" " + prefix + "tabhide ") > -1) {
                                        a[k].parentElement.className = prefix + "tabhide " + prefix + "tabshidden";
                                    }
                                }

                                a[k].className = "";
                            }

                        } else {
                            a[0].className = SwSimpleTabs.sbCurrentNavClass;
                        }

                        a[k].onclick = function() {
                            SwSimpleTabs.setCurrent(prefix, this, prefix + "TabsCookie", cookieDays);
                            return false;
                        };
                    }
                }
            }

            // Tab Content
            var div = document.getElementsByClassName(prefix + "TabsContent");
            var countDivs = 0;
            for (var l = 0; l < div.length; l++) {

                div[l].setAttribute("id", prefix + "Tabs_div_" + [countDivs]);
                if (SwSimpleTabs.readCookie(prefix + "TabsCookie")) {
                    var cookieElements = SwSimpleTabs.readCookie(prefix + "TabsCookie").split("_");
                    var curTabCont = cookieElements[1];
                    if (curTabCont == [countDivs]) {
                        div[l].className = prefix + "TabsContent" + " " + SwSimpleTabs.sbCurrentTabClass;

                        if (typeof (cookieElements[2]) != 'undefined') {
                            var curTab = document.getElementById(prefix + "Tabs_div_" + curTabCont);
                            curTab.style.display = "none";
                        }
                    } else {
                        div[l].className = prefix + "TabsContent";
                    }
                } else {
                    div[0].className = prefix + "TabsContent" + " " + SwSimpleTabs.sbCurrentTabClass;
                }

                countDivs++;
            }

            // End navigation and content block handling
        }
    },
    // Function to set the current tab
    setCurrent: function(prefix, elm, cookie, cookieDays) {

        if ((" " + elm.parentElement.className + " ").replace(/[\n\t]/g, " ").indexOf(" " + prefix + "tabhide ") > -1) {



            if ((" " + elm.parentElement.className + " ").replace(/[\n\t]/g, " ").indexOf(" " + prefix + "tabshidden ") > -1) {

                elm.parentElement.className = prefix + "tabhide";

                if (cookieDays > 0) {
                    if (this.readCookie(prefix + "TabsCookie")) {
                        var cookieElements = this.readCookie(prefix + "TabsCookie").split("_");
                        if (typeof (cookieElements[2]) != 'undefined') {
                            elm1 = document.querySelectorAll('[data-idt="' + cookieElements[1] + '"]');
                            this.setTab(elm1[0], prefix, cookie, cookieDays);
                        }
                    }
                }

            } else {
                var otherDivs = document.getElementsByClassName(prefix + "TabsContent");
                var otherParentDivs = document.getElementsByClassName(prefix + "hidetabsparent");
                this.eraseCookie(cookie);
                for (var i = 0; i < otherParentDivs.length; i++) {
                    if ((" " + otherDivs[i].className + " ").replace(/[\n\t]/g, " ").indexOf(" currentTab ") > -1) {
                        otherParentDivs[i].style.display = "none";
                    }
                }

                elm.parentElement.className = prefix + "tabhide " + prefix + "tabshidden";
                for (var i = 0; i < otherDivs.length; i++) {
                    if ((" " + otherDivs[i].className + " ").replace(/[\n\t]/g, " ").indexOf(" currentTab ") > -1) {
                        otherDivs[i].style.display = "none";
                    }
                }
                if (cookieDays > 0) {

                    var containerDiv = document.getElementsByClassName(prefix + "Tabs");
                    for (var i = 0; i < containerDiv.length; i++) {

                        // Navigation
                        var ul = containerDiv[i].getElementsByTagName(SwSimpleTabs.sbContainerTagName);
                        for (var j = 0; j < ul.length; j++) {

                            if (ul[j].classList.contains(prefix + "TabsNavigation")) {

                                var a = ul[j].getElementsByTagName("a");
                                for (var k = 0; k < a.length; k++) {
                                    if ((" " + a[k].className + " ").replace(/[\n\t]/g, " ").indexOf(" selected ") > -1) {
                                        thisContainerID = a[k].getAttribute("data-idt");
                                    }
                                }
                            }
                        }
                    }

                    this.createCookie(cookie, prefix + "TabsCookie" + '_' + thisContainerID + '_1', cookieDays);
                }
            }

        } else {

            this.setTab(elm, prefix, cookie, cookieDays);
        }
    },
    setTab: function(elm, prefix, cookie, cookieDays) {

        this.eraseCookie(cookie);

        var otherHidders = document.getElementsByClassName(prefix + "tabshidden");

        for (var i = 0; i < otherHidders.length; i++) {
            otherHidders[i].className = prefix + "tabhide";
        }

        var otherParentDivs = document.getElementsByClassName(prefix + "hidetabsparent");

        for (var i = 0; i < otherParentDivs.length; i++) {
            otherParentDivs[i].removeAttribute('style');
        }

        //get container ID
        var thisContainerID = elm.getAttribute("data-idt");
        // change to clicked anchor
        var otherLinks = elm.parentNode.parentNode.getElementsByTagName("a");
        for (var n = 0; n < otherLinks.length; n++) {
            otherLinks[n].className = "";
        }

        elm.className = SwSimpleTabs.sbCurrentNavClass;
        var otherDivs = document.getElementsByClassName(prefix + "TabsContent");
        for (var i = 0; i < otherDivs.length; i++) {
            if ((" " + otherDivs[i].className + " ").replace(/[\n\t]/g, " ").indexOf(" currentTab ") > -1) {
                otherDivs[i].removeAttribute('style');
            }
            if (i != thisContainerID) {
                otherDivs[i].className = prefix + "TabsContent";
            }
        }

        document.getElementById(prefix + "Tabs" + "_div_" + thisContainerID).className = prefix + "TabsContent" + " " + SwSimpleTabs.sbCurrentTabClass;
        // set cookie
        if (cookieDays > 0) {
            this.createCookie(cookie, prefix + "TabsCookie" + '_' + thisContainerID, cookieDays);
        }
    },

    // Cookies
    createCookie: function(name, value, days) {
        if (days) {
            var date = new Date();
            date.setTime(date.getTime() + (days * 24 * 60 * 60 * 1000));
            var expires = "; expires=" + date.toGMTString();
        } else
            var expires = "";
        document.cookie = name + "=" + value + expires + "; path=/";
    },
    readCookie: function(name) {
        var nameEQ = name + "=";
        var ca = document.cookie.split(';');
        for (var i = 0; i < ca.length; i++) {
            var c = ca[i];
            while (c.charAt(0) == ' ')
                c = c.substring(1, c.length);
            if (c.indexOf(nameEQ) == 0)
                return c.substring(nameEQ.length, c.length);
        }
        return null;
    },
    eraseCookie: function(name) {
        this.createCookie(name, "", -1);
    }
    // Loader
    /* addLoadEvent: function(func) {
     var oldonload = window.onload;
     if (typeof window.onload != 'function') {
     window.onload = func;
     } else {
     window.onload = function() {
     if (oldonload) {
     oldonload();
     }
     func();
     };
     }
     }*/
};

// Load SimpleTabs
//SwSimpleTabs.addLoadEvent(SwSimpleTabs.init);
