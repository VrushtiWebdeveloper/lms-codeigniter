$(document).ready(function () {
    "use strict";

    // ── Guard: only initialize each wizard if its element EXISTS on this page.
    // Without this guard the bootstrapWizard plugin can pick up wizard HTML from
    // the browser's back/forward cache (bfcache) when navigating between pages,
    // injecting e.g. the Student Add Form wizard into the Course Edit page.

    if ($("#basicwizard").length) {
        $("#basicwizard").bootstrapWizard();
    }

    if ($("#progressbarwizard").length) {
        $("#progressbarwizard").bootstrapWizard({
            onTabShow: function (tab, navigation, index) {
                var percent = (index + 1) / navigation.find("li").length * 100;
                $("#progressbarwizard").find(".bar").css({ width: percent + "%" });
            }
        });
    }

    if ($("#btnwizard").length) {
        $("#btnwizard").bootstrapWizard({
            nextSelector:     ".button-next",
            previousSelector: ".button-previous",
            firstSelector:    ".button-first",
            lastSelector:     ".button-last"
        });
    }

    if ($("#rootwizard").length) {
        $("#rootwizard").bootstrapWizard({
            onNext: function (tab, navigation, index) {
                var $form = $($(tab).data("targetForm"));
                if ($form && $form.length) {
                    $form.addClass("was-validated");
                    if ($form[0].checkValidity() === false) {
                        event.preventDefault();
                        event.stopPropagation();
                        return false;
                    }
                }
            }
        });
    }
});