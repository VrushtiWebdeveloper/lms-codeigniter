<?php
    /*
     * FIX 3 — The original chart had hardcoded:
     *     min: 10, max: 100, stepSize: 10
     * This means if your revenue is 0, 500, or 5000, the Y-axis
     * was always 0–100 with gridlines at 10, making the line look
     * flat or invisible. Fixed: remove the fixed min/max so Chart.js
     * auto-scales based on your actual revenue data.
     */
    $months = array('january', 'february', 'march', 'april', 'may', 'june',
                    'july', 'august', 'september', 'october', 'november', 'december');
    $month_wise_income = array();

    for ($i = 0; $i < 12; $i++) {
        $first_day_of_month = "1 ".ucfirst($months[$i])." ".date("Y").' 00:00:00';
        $last_day_of_month  = cal_days_in_month(CAL_GREGORIAN, $i+1, date("Y"))
                              ." ".ucfirst($months[$i])." ".date("Y").' 00:00:00';
        $this->db->select_sum('admin_revenue');
        $this->db->where('date_added >=', strtotime($first_day_of_month));
        $this->db->where('date_added <=', strtotime($last_day_of_month));
        $total_admin_revenue = $this->db->get('payment')->row()->admin_revenue;
        array_push($month_wise_income, ($total_admin_revenue > 0) ? (float)$total_admin_revenue : 0);
    }

    $status_wise_courses      = $this->crud_model->get_status_wise_courses();
    $number_of_active_course  = $status_wise_courses['active']->num_rows();
    $number_of_pending_course = $status_wise_courses['pending']->num_rows();

    /* Build JSON-safe arrays once in PHP — avoids mixing PHP/JS in the chart call */
    $month_labels_json  = json_encode(array_map('ucfirst', $months));
    $month_income_json  = json_encode($month_wise_income);
    $active_label  = addslashes(get_phrase('active_course'));
    $pending_label = addslashes(get_phrase('pending_course'));
    $this_year_label = addslashes(get_phrase('this_year'));
?>

<script type="text/javascript">
!function(o) {
    "use strict";
    var t = function() {
        this.$body = o("body");
        this.charts = [];
    };

    t.prototype.respChart = function(r, a, n, e) {
        Chart.defaults.global.defaultFontColor = "#8391a2";
        Chart.defaults.scale.gridLines.color   = "#8391a2";
        var i = r.get(0).getContext("2d");
        var s = o(r).parent();
        return function() {
            var t;
            r.attr("width", o(s).width());
            switch (a) {
                case "Line":
                    t = new Chart(i, { type: "line",     data: n, options: e }); break;
                case "Doughnut":
                    t = new Chart(i, { type: "doughnut", data: n, options: e }); break;
            }
            return t;
        }();
    };

    t.prototype.initCharts = function() {
        var t = [];

        /* ── Area chart: monthly admin revenue ─────────────────────────── */
        if (0 < o("#task-area-chart").length) {
            t.push(this.respChart(o("#task-area-chart"), "Line", {
                labels: <?php echo $month_labels_json; ?>,
                datasets: [{
                    label: "<?php echo $this_year_label; ?>",
                    backgroundColor: "rgba(114, 124, 245, 0.3)",
                    borderColor: "#727cf5",
                    pointBackgroundColor: "#727cf5",
                    pointRadius: 4,
                    data: <?php echo $month_income_json; ?>
                }]
            }, {
                maintainAspectRatio: false,
                legend:   { display: false },
                tooltips: { intersect: false },
                hover:    { intersect: true },
                plugins:  { filler: { propagate: false } },
                scales: {
                    xAxes: [{
                        gridLines: { color: "rgba(0,0,0,0.05)" }
                    }],
                    yAxes: [{
                        /*
                         * FIX 3 — Removed hardcoded min:10, max:100, stepSize:10.
                         * Chart.js now auto-scales from 0 to your highest revenue
                         * value, so the line always fills the chart area properly.
                         */
                        ticks: {
                            beginAtZero: true,
                            callback: function(value) {
                                return value;   // show actual number, not percentage
                            }
                        },
                        display: true,
                        gridLines: {
                            color: "rgba(0,0,0,0.05)"
                        }
                    }]
                }
            }));
        }

        /* ── Doughnut chart: active vs pending courses ──────────────────── */
        if (0 < o("#project-status-chart").length) {
            t.push(this.respChart(o("#project-status-chart"), "Doughnut", {
                labels: ["<?php echo $active_label; ?>", "<?php echo $pending_label; ?>"],
                datasets: [{
                    data: [
                        <?php echo (int)$number_of_active_course; ?>,
                        <?php echo (int)$number_of_pending_course; ?>
                    ],
                    backgroundColor: ["#0acf97", "#FFC107"],
                    borderColor: "transparent",
                    borderWidth: "2"
                }]
            }, {
                maintainAspectRatio: false,
                cutoutPercentage: 80,
                legend: { display: false }
            }));
        }

        return t;
    };

    t.prototype.init = function() {
        var r = this;
        Chart.defaults.global.defaultFontFamily =
            '-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Oxygen-Sans,Ubuntu,Cantarell,"Helvetica Neue",sans-serif';
        r.charts = this.initCharts();
        o(window).on("resize", function() {
            o.each(r.charts, function(t, r) {
                try { r.destroy(); } catch(t) {}
            });
            r.charts = r.initCharts();
        });
    };

    o.ChartJs = new t;
    o.ChartJs.Constructor = t;

}(window.jQuery),
function(t) {
    "use strict";
    window.jQuery.ChartJs.init();
}();
</script>