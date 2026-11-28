/*
   Licensed to the Apache Software Foundation (ASF) under one or more
   contributor license agreements.  See the NOTICE file distributed with
   this work for additional information regarding copyright ownership.
   The ASF licenses this file to You under the Apache License, Version 2.0
   (the "License"); you may not use this file except in compliance with
   the License.  You may obtain a copy of the License at

       http://www.apache.org/licenses/LICENSE-2.0

   Unless required by applicable law or agreed to in writing, software
   distributed under the License is distributed on an "AS IS" BASIS,
   WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
   See the License for the specific language governing permissions and
   limitations under the License.
*/
var showControllersOnly = false;
var seriesFilter = "";
var filtersOnlySampleSeries = true;

/*
 * Add header in statistics table to group metrics by category
 * format
 *
 */
function summaryTableHeader(header) {
    var newRow = header.insertRow(-1);
    newRow.className = "tablesorter-no-sort";
    var cell = document.createElement('th');
    cell.setAttribute("data-sorter", false);
    cell.colSpan = 1;
    cell.innerHTML = "Requests";
    newRow.appendChild(cell);

    cell = document.createElement('th');
    cell.setAttribute("data-sorter", false);
    cell.colSpan = 3;
    cell.innerHTML = "Executions";
    newRow.appendChild(cell);

    cell = document.createElement('th');
    cell.setAttribute("data-sorter", false);
    cell.colSpan = 7;
    cell.innerHTML = "Response Times (ms)";
    newRow.appendChild(cell);

    cell = document.createElement('th');
    cell.setAttribute("data-sorter", false);
    cell.colSpan = 1;
    cell.innerHTML = "Throughput";
    newRow.appendChild(cell);

    cell = document.createElement('th');
    cell.setAttribute("data-sorter", false);
    cell.colSpan = 2;
    cell.innerHTML = "Network (KB/sec)";
    newRow.appendChild(cell);
}

/*
 * Populates the table identified by id parameter with the specified data and
 * format
 *
 */
function createTable(table, info, formatter, defaultSorts, seriesIndex, headerCreator) {
    var tableRef = table[0];

    // Create header and populate it with data.titles array
    var header = tableRef.createTHead();

    // Call callback is available
    if(headerCreator) {
        headerCreator(header);
    }

    var newRow = header.insertRow(-1);
    for (var index = 0; index < info.titles.length; index++) {
        var cell = document.createElement('th');
        cell.innerHTML = info.titles[index];
        newRow.appendChild(cell);
    }

    var tBody;

    // Create overall body if defined
    if(info.overall){
        tBody = document.createElement('tbody');
        tBody.className = "tablesorter-no-sort";
        tableRef.appendChild(tBody);
        var newRow = tBody.insertRow(-1);
        var data = info.overall.data;
        for(var index=0;index < data.length; index++){
            var cell = newRow.insertCell(-1);
            cell.innerHTML = formatter ? formatter(index, data[index]): data[index];
        }
    }

    // Create regular body
    tBody = document.createElement('tbody');
    tableRef.appendChild(tBody);

    var regexp;
    if(seriesFilter) {
        regexp = new RegExp(seriesFilter, 'i');
    }
    // Populate body with data.items array
    for(var index=0; index < info.items.length; index++){
        var item = info.items[index];
        if((!regexp || filtersOnlySampleSeries && !info.supportsControllersDiscrimination || regexp.test(item.data[seriesIndex]))
                &&
                (!showControllersOnly || !info.supportsControllersDiscrimination || item.isController)){
            if(item.data.length > 0) {
                var newRow = tBody.insertRow(-1);
                for(var col=0; col < item.data.length; col++){
                    var cell = newRow.insertCell(-1);
                    cell.innerHTML = formatter ? formatter(col, item.data[col]) : item.data[col];
                }
            }
        }
    }

    // Add support of columns sort
    table.tablesorter({sortList : defaultSorts});
}

$(document).ready(function() {

    // Customize table sorter default options
    $.extend( $.tablesorter.defaults, {
        theme: 'blue',
        cssInfoBlock: "tablesorter-no-sort",
        widthFixed: true,
        widgets: ['zebra']
    });

    var data = {"OkPercent": 96.59050966608085, "KoPercent": 3.4094903339191562};
    var dataset = [
        {
            "label" : "FAIL",
            "data" : data.KoPercent,
            "color" : "#FF6347"
        },
        {
            "label" : "PASS",
            "data" : data.OkPercent,
            "color" : "#9ACD32"
        }];
    $.plot($("#flot-requests-summary"), dataset, {
        series : {
            pie : {
                show : true,
                radius : 1,
                label : {
                    show : true,
                    radius : 3 / 4,
                    formatter : function(label, series) {
                        return '<div style="font-size:8pt;text-align:center;padding:2px;color:white;">'
                            + label
                            + '<br/>'
                            + Math.round10(series.percent, -2)
                            + '%</div>';
                    },
                    background : {
                        opacity : 0.5,
                        color : '#000'
                    }
                }
            }
        },
        legend : {
            show : true
        }
    });

    // Creates APDEX table
    createTable($("#apdexTable"), {"supportsControllersDiscrimination": true, "overall": {"data": [0.38312829525483305, 500, 1500, "Total"], "isController": false}, "titles": ["Apdex", "T (Toleration threshold)", "F (Frustration threshold)", "Label"], "items": [{"data": [0.0, 500, 1500, "B3 GET /peminjamans/create"], "isController": false}, {"data": [0.5, 500, 1500, "B4 POST /peminjamans (ajukan booking)"], "isController": false}, {"data": [0.7256235827664399, 500, 1500, "05 GET /peminjamans/create"], "isController": false}, {"data": [0.0, 500, 1500, "B2 POST /login"], "isController": false}, {"data": [0.5, 500, 1500, "B1 GET /login"], "isController": false}, {"data": [0.768640350877193, 500, 1500, "04 GET /peminjamans"], "isController": false}, {"data": [0.7367816091954023, 500, 1500, "06 POST /logout"], "isController": false}, {"data": [0.010183299389002037, 500, 1500, "02 POST /login"], "isController": false}, {"data": [0.1336116910229645, 500, 1500, "03 GET /dashboard"], "isController": false}, {"data": [0.052336448598130844, 500, 1500, "01 GET /login"], "isController": false}]}, function(index, item){
        switch(index){
            case 0:
                item = item.toFixed(3);
                break;
            case 1:
            case 2:
                item = formatDuration(item);
                break;
        }
        return item;
    }, [[0, 0]], 3);

    // Create statistics table
    createTable($("#statisticsTable"), {"supportsControllersDiscrimination": true, "overall": {"data": ["Total", 2845, 97, 3.4094903339191562, 4632.289279437607, 54, 30046, 1358.0, 16833.000000000004, 23798.3, 28062.61999999999, 13.449374568627265, 285.1033856037918, 10.933369089011697], "isController": false}, "titles": ["Label", "#Samples", "FAIL", "Error %", "Average", "Min", "Max", "Median", "90th pct", "95th pct", "99th pct", "Transactions/s", "Received", "Sent"], "items": [{"data": ["B3 GET /peminjamans/create", 3, 1, 33.333333333333336, 22976.333333333332, 19156, 30015, 19758.0, 30015.0, 30015.0, 30015.0, 0.02693989708959312, 0.25349987147424097, 0.01639896079346977], "isController": false}, {"data": ["B4 POST /peminjamans (ajukan booking)", 3, 1, 33.333333333333336, 8906.333333333334, 450, 25667, 602.0, 25667.0, 25667.0, 25667.0, 0.025749083761769476, 0.08976137304843403, 0.029763996236342256], "isController": false}, {"data": ["05 GET /peminjamans/create", 441, 16, 3.6281179138321997, 627.6077097505671, 95, 7098, 476.0, 929.8, 1435.2999999999997, 6209.21999999999, 2.197068582417473, 26.49129513549835, 2.006112426328454], "isController": false}, {"data": ["B2 POST /login", 1, 0, 0.0, 5774.0, 5774, 5774, 5774.0, 5774.0, 5774.0, 5774.0, 0.17319016279875304, 0.27162441548320054, 0.18553672713889852], "isController": false}, {"data": ["B1 GET /login", 1, 0, 0.0, 932.0, 932, 932, 932.0, 932.0, 932.0, 932.0, 1.0729613733905579, 10.972706545064376, 0.2085149543991416], "isController": false}, {"data": ["04 GET /peminjamans", 456, 16, 3.508771929824561, 623.2609649122807, 69, 11280, 442.5, 822.0, 1058.8499999999995, 6007.77, 2.2195289341880464, 72.43247088541438, 2.0114480966079173], "isController": false}, {"data": ["06 POST /logout", 435, 15, 3.4482758620689653, 646.3540229885062, 54, 7350, 451.0, 957.6000000000005, 1361.9999999999998, 6897.119999999995, 2.164168337470958, 3.7775290141591333, 2.227863216476535], "isController": false}, {"data": ["02 POST /login", 491, 16, 3.258655804480652, 5696.623217922605, 582, 27171, 5019.0, 7888.200000000001, 8966.8, 25251.76, 2.3460830924337626, 4.035545316494255, 2.456097733055403], "isController": false}, {"data": ["03 GET /dashboard", 479, 16, 3.3402922755741127, 1919.895615866388, 58, 7503, 1813.0, 2824.0, 3163.0, 5826.599999999997, 2.310382250090438, 159.68262955203184, 2.0625169570722295], "isController": false}, {"data": ["01 GET /login", 535, 16, 2.9906542056074765, 15920.91775700933, 56, 30046, 16797.0, 25296.0, 28246.199999999997, 30016.84, 2.534343912837518, 25.343180068687825, 0.4777847065963998], "isController": false}]}, function(index, item){
        switch(index){
            // Errors pct
            case 3:
                item = item.toFixed(2) + '%';
                break;
            // Mean
            case 4:
            // Mean
            case 7:
            // Median
            case 8:
            // Percentile 1
            case 9:
            // Percentile 2
            case 10:
            // Percentile 3
            case 11:
            // Throughput
            case 12:
            // Kbytes/s
            case 13:
            // Sent Kbytes/s
                item = item.toFixed(2);
                break;
        }
        return item;
    }, [[0, 0]], 0, summaryTableHeader);

    // Create error table
    createTable($("#errorsTable"), {"supportsControllersDiscrimination": false, "titles": ["Type of error", "Number of errors", "% in errors", "% in all samples"], "items": [{"data": ["Test failed: code expected to equal /\\n\\n****** received  : [[[302]]]\\n\\n****** comparison: [[[200]]]\\n\\n/", 48, 49.48453608247423, 1.687170474516696], "isController": false}, {"data": ["419/unknown status", 32, 32.98969072164948, 1.124780316344464], "isController": false}, {"data": ["Non HTTP response code: java.net.SocketTimeoutException/Non HTTP response message: Read timed out", 17, 17.52577319587629, 0.5975395430579965], "isController": false}]}, function(index, item){
        switch(index){
            case 2:
            case 3:
                item = item.toFixed(2) + '%';
                break;
        }
        return item;
    }, [[1, 1]]);

        // Create top5 errors by sampler
    createTable($("#top5ErrorsBySamplerTable"), {"supportsControllersDiscrimination": false, "overall": {"data": ["Total", 2845, 97, "Test failed: code expected to equal /\\n\\n****** received  : [[[302]]]\\n\\n****** comparison: [[[200]]]\\n\\n/", 48, "419/unknown status", 32, "Non HTTP response code: java.net.SocketTimeoutException/Non HTTP response message: Read timed out", 17, "", "", "", ""], "isController": false}, "titles": ["Sample", "#Samples", "#Errors", "Error", "#Errors", "Error", "#Errors", "Error", "#Errors", "Error", "#Errors", "Error", "#Errors"], "items": [{"data": ["B3 GET /peminjamans/create", 3, 1, "Non HTTP response code: java.net.SocketTimeoutException/Non HTTP response message: Read timed out", 1, "", "", "", "", "", "", "", ""], "isController": false}, {"data": ["B4 POST /peminjamans (ajukan booking)", 3, 1, "419/unknown status", 1, "", "", "", "", "", "", "", ""], "isController": false}, {"data": ["05 GET /peminjamans/create", 441, 16, "Test failed: code expected to equal /\\n\\n****** received  : [[[302]]]\\n\\n****** comparison: [[[200]]]\\n\\n/", 16, "", "", "", "", "", "", "", ""], "isController": false}, {"data": [], "isController": false}, {"data": [], "isController": false}, {"data": ["04 GET /peminjamans", 456, 16, "Test failed: code expected to equal /\\n\\n****** received  : [[[302]]]\\n\\n****** comparison: [[[200]]]\\n\\n/", 16, "", "", "", "", "", "", "", ""], "isController": false}, {"data": ["06 POST /logout", 435, 15, "419/unknown status", 15, "", "", "", "", "", "", "", ""], "isController": false}, {"data": ["02 POST /login", 491, 16, "419/unknown status", 16, "", "", "", "", "", "", "", ""], "isController": false}, {"data": ["03 GET /dashboard", 479, 16, "Test failed: code expected to equal /\\n\\n****** received  : [[[302]]]\\n\\n****** comparison: [[[200]]]\\n\\n/", 16, "", "", "", "", "", "", "", ""], "isController": false}, {"data": ["01 GET /login", 535, 16, "Non HTTP response code: java.net.SocketTimeoutException/Non HTTP response message: Read timed out", 16, "", "", "", "", "", "", "", ""], "isController": false}]}, function(index, item){
        return item;
    }, [[0, 0]], 0);

});
