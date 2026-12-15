'use strict';
function News() {
  var _self = this;

  // request with news data-value params
  this.getNews = function () {
    //clear news block
    $("#news-load-block").empty();
    // show loading animation
    $("#loading").fadeIn(0);

    // start change filter func. Active classes must be set already

    var filter = $(".news-type-filter .filter-button.active").attr("data-value");
    var period = $(".news-period-filter .filter-button.active").attr("data-value");
    var category = $("select.category").val();
	
	$.post("/ajax.php?type=getNews", {filter: {sort: filter, period: period, category: category}}, function(data){
		_self.addNews(JSON.parse(data));
	});
  };

  // add news in HTML
  this.addNews = function (data){
    //clear news block
    $("#news-load-block").empty();
    // hide loading animation
    $("#loading").fadeOut(0);

    //start get news. Each news will be append to parent container
      $.each(data, function (i, obj) {

        var day = formatDate(obj.newsTimePublic).day;
        var time = formatDate(obj.newsTimePublic).time;

        // SVG STYLES
        var svgTime =
          '<svg version="1.1" xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" x="0px" y="0px" \
                viewBox="0 0 15 15" style="enable-background:new 0 0 15 15;" xml:space="preserve"> \
            <g> \
              <g> \
                <path style="fill:#B3B3B3;" d="M7.5,0C3.358,0,0,3.358,0,7.5C0,11.642,3.358,15,7.5,15S15,11.642,15,7.5C15,3.358,11.642,0,7.5,0z \
                      M8.269,7.67c0,0.147-0.065,0.287-0.177,0.382L4.682,10.93c-0.094,0.079-0.208,0.118-0.322,0.118 \
                      c-0.143,0-0.284-0.061-0.382-0.178c-0.178-0.211-0.152-0.526,0.059-0.704l3.232-2.729V3.45c0-0.276,0.224-0.5,0.5-0.5 \
                      s0.5,0.224,0.5,0.5V7.67z"/> \
              </g> \
            </g> \
          </svg>';

        var svgLikes =
          '<svg version="1.1" xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" x="0px" y="0px"\
                viewBox="0 0 20 14" style="enable-background:new 0 0 20 14;" xml:space="preserve">\
            <style type="text/css">.st0{fill:#B3B3B3;}</style>\
            <g>\
              <g>\
                <path class="st0" d="M11.9,0c0.2,0,0.3,0,0.5,0c0,0,0,0,0.1,0c0.6,0.2,1,0.6,1.1,1.2c0.2,0.7,0.1,1.3-0.2,2\
                      c-0.2,0.4-0.4,0.7-0.5,1.1c-0.1,0.3-0.3,0.6-0.3,1c0,0.2,0.1,0.3,0.3,0.3c1,0,2.1-0.1,3.1,0c0.4,0,0.6,0.2,0.9,0.4\
                      c0.1,0.2,0.3,0.3,0.4,0.5c0.2,0.3,0.2,0.6-0.1,0.9c-0.3,0.4-0.3,0.4-0.1,0.9C17.5,9,17.5,9,17,9.5c-0.2,0.2-0.3,0.5-0.1,0.8\
                      c0.3,0.6,0.2,1-0.3,1.4c0,0,0,0,0,0c-0.2,0.2-0.3,0.4-0.3,0.7c0,0.2,0,0.4-0.1,0.5c-0.3,0.5-0.7,0.9-1.4,1c-0.7,0.1-1.3,0.1-2,0.1\
                      c-0.9,0-1.7,0-2.6-0.2c-0.9-0.1-1.7-0.3-2.6-0.5c-0.2,0-0.3-0.1-0.3-0.3c0-1.2,0-2.3,0-3.5c0-0.6,0-1.2,0-1.7c0-0.2,0-0.3,0.2-0.3\
                      c0.2,0,0.4-0.1,0.5-0.2c0.2-0.1,0.3-0.3,0.4-0.5C9,6.3,9.4,5.6,9.6,4.8c0.2-0.5,0.5-1,1-1.3c0.4-0.3,0.7-0.7,0.8-1.2\
                      c0.2-0.6,0.3-1.3,0.3-2C11.8,0.2,11.8,0.1,11.9,0z"/>\
                <path class="st0" d="M2.6,7.6c0.2-0.3,0.5-0.4,0.8-0.4c0.5,0,0.9,0,1.4,0c0.4,0,0.7,0.2,0.7,0.7c0,1.7,0,3.4,0,5.1\
                      c0,0.5-0.2,0.7-0.7,0.7c-0.5,0-0.9,0-1.4,0c-0.3,0-0.6-0.1-0.7-0.4C2.6,11.4,2.6,9.5,2.6,7.6z"/>\
              </g>\
            </g>\
          </svg>';

        // ADDING NEWS VIA TEMPLATE
		 var news = '<a class="news-item" href="'+ obj.newsUrl + '" target="_blank"> \
                       <div class="donor"> \
                         <img class="donor-icon" src="/assets/media/feeds/' + obj.feedImage + '" alt=' + obj.feedTitle + '> \
                         <span>' + obj.feedTitle + '</span> \
                       </div> \
                       <div class="date"> \
                         <figure class="svg-box">'+ svgTime +'</figure> \
                         <span>' + day + ' в ' + time + '</span>\
                       </div> \
                       <div class="article">' + obj.newsHeader + '</div> \
                       <div class="news-icons-container"> \
                         <div class="social-block"> \
                           <figure class="svg-box">'+ svgLikes +'</figure> \
                           <span>' + obj.newsLikes + '</span> \
                         </div> \
                       </div> \
                     </a>';

        $("#news-load-block").append(news);
      }); // end each loop
  };
};