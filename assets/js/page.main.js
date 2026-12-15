/*** CHANGE FILTERS BY CLICK ****/
$(document).on("click", ".filter-button", function (e) {
  var $button = $(this).closest(".filter-button");
  $button.closest(".news-filters").find(".filter-button").removeClass("active").filter($button).addClass("active");

  news.getNews();
});

$(document).on("change", "select.category", function(e){
  news.getNews();
})

/*** get UTC date string and make it readable ***/
function formatDate(date) {
  var d = date.split(" ");
  var d2 = d[0].split("-");
  
  var todayDate = new Date();
  var day = todayDate.getDate();
  var month = todayDate.getMonth() + 1;
  
  var dayFull = (parseInt(d2[2]) == day && parseInt(d2[1]) == month) ? "Сегодня" : d2[2] + "." + d2[1] + "." + d2[0];
  
  return {day: dayFull, time: d[1].substring(0,5)};
}


/**** COPY LINK BUTTON *****/
$(".copy-link-btn").click(function (e) {
  e.preventDefault();
  var $tooltip = $(this).find(".copy-link-tooltip");
  if ($tooltip.hasClass("copy-link-popup")) return;

  $tooltip.show().addClass("copy-link-popup");

  setTimeout(function () {
    $tooltip.hide().removeClass("copy-link-popup");
  }, 1300);
});
