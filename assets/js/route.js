/*** GLOBAL VARIABLES ***/
var pageName = false;

var news = new News(); // news class
var radio = new Radio(); // radio class
//var chat = new Chat();

$(window).on("hashchange", function () {
	var nextPage = urlHash.getState("page");
	if (pageName === nextPage) {
		return;
	}

	pageName = nextPage;
	var showRadio = pageName === "radio";
	$(".page-title").text(showRadio ? "Радіо" : "Новини");
	$(".page-news").toggle(!showRadio);
	$(".page-radio").toggle(showRadio);
	$("#main-nav a").removeAttr("aria-current")
		.filter(showRadio ? '[href="#page=radio"]' : '[href="#"]')
		.attr("aria-current", "page");
	if (!showRadio) {
		news.getNews();
	}
});

// if radio on and current page is not a radio page, move to the radio page
if (urlHash.getState("playRadio") && urlHash.getState("page") !== "radio") {
	urlHash.pushState({page: "radio"});
}

$(window).trigger("hashchange");

$.get("/ajax.php?type=getRadio", function(data){
	radio.init(JSON.parse(data));
})
