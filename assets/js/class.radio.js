'use strict';

function Radio() {
  var _self = this;
  var audio = document.getElementById("radio-audio");
  var $toggle = $(".toggle-radio-btn");
  var stationIndex = -1;

  this._radioData = [];
  this._interval = false;

  /** radio mobile page init **/
  this.init = function (data){
    _self._radioData = data;

    // get and output radio list
    _self.getRadioList(_self._radioData);

    _self.radioPlayerInit();
    _self.changeRadioStation();

    var requestedStation = urlHash.getState("playRadio");
    if (requestedStation !== undefined) {
      _self.autoPlay(requestedStation);
    }
  };

  /** get lastStation played radio from cookie. If it not exists, set radio channel number to 1 **/
  this.lastStationNum = function (){
    var savedIndex = parseInt(getCookie("radioChanel"), 10);
    if (_self._radioData[savedIndex]) {
      return savedIndex;
    }
    return _self._radioData[1] ? 1 : 0;
  };

  /** retrieve and output radio stations in radio list container **/
  this.getRadioList = function (){
    $.each( _self._radioData, function(i, value ) {
      // set active class to radio station from cookie, or to first
      var active;
      if (i == _self.lastStationNum()){
        active = " active";
      } else {
        active = '';
      }

      $('#radio-station-list').append(
        '<li class="radio-station round-corners' + active +'" data-chanel="' + i + '"> \
          <figure class="station-img">' + value.radioLogo + '</figure> \
          <div class="station-name">' + value.radioTitle + '</div> \
         </li>'
      ); // end append func
    }); // end each func
  };

  function selectStation(index) {
    var station = _self._radioData[index];
    if (!station) {
      return false;
    }
    if (stationIndex !== index) {
      stationIndex = index;
      audio.src = station.radioUrl;
      $(".radio-station").removeClass("active").filter('[data-chanel="' + index + '"]').addClass("active");
      $("#current-station .station-img").html(station.radioLogo);
    }
    return true;
  }

  function setToggleState(playing) {
    $toggle.toggleClass("is-playing", playing)
      .attr("aria-label", playing ? "Призупинити радіо" : "Увімкнути радіо");
  }

  function stopPlayback() {
    clearInterval(_self._interval);
    setToggleState(false);
    urlHash.removeState("playRadio");
    document.title = "Радіо України";
  }

  function playRadio() {
    var requestedIndex = stationIndex;
    if (audio.error) {
      audio.load();
    }
    audio.play().catch(function (error) {
      if (error.name !== "AbortError" && stationIndex === requestedIndex && audio.paused) {
        stopPlayback();
      }
    });
  }

  this.radioPlayerInit = function () {
    $toggle.prop("disabled", !selectStation(_self.lastStationNum()));
    $toggle.on("click", function () {
      if (audio.paused) {
        playRadio();
      } else {
        audio.pause();
      }
    });

    audio.addEventListener("play", function () {
      if (audio.paused) {
        return;
      }
      setToggleState(true);
      document.title = _self._radioData[stationIndex].radioTitle;
      urlHash.pushState({playRadio: stationIndex});
      _self.updateRadioData();
      clearInterval(_self._interval);
      _self._interval = setInterval(_self.updateRadioData, 10000);
    });

    audio.addEventListener("pause", function () {
      if (audio.paused) {
        stopPlayback();
      }
    });
    audio.addEventListener("ended", stopPlayback);
    audio.addEventListener("error", function () {
      audio.pause();
      stopPlayback();
    });
  };

  /** output song name, make marks copy and search radio buttons **/
  this.updateRadioData = function (){
    var station = _self._radioData[stationIndex];

    $.post("/ajax.php?type=getAudioName", {url: station.radioUrl}, function(data){
      if (audio.paused || station !== _self._radioData[stationIndex]) {
        return;
      }
      $(".radio-action__box .radio-actions__btn").show();

      //fill artist and song name fields
      if (data.artist && data.track) {
        $(".artist").text(data.artist);
        $(".track-name").text(data.track);
      } else {
        $(".artist").text('');
        $(".track-name").text('');
      }

      // copy song to the buffer by cliking on copy link button
      if(data.artist || data.track) {
        var btns = document.querySelectorAll(".copy-link-btn");
        var btnArr = Array.prototype.slice.call( btns, 0 );

        btnArr.forEach(function (element, i, arr){
          element.setAttribute("data-clipboard-text", data.artist + " - " + data.track);

          // used clipboard js lib. More on https://clipboardjs.com
          var clipboard = new Clipboard(element);
        });
      }

      // find the song on YouTube
      if(data.full) {
        $(".radio-action__box").show();
        $(".youtube-link").attr("href", "https://www.youtube.com/results?search_query="+ encodeURIComponent(data.full));
      } else {
        $(".radio-action__box").hide();
		$(".artist").text('Назва треку невідома ;(');
      }

    }, "json").fail(function(){
      if (audio.paused || station !== _self._radioData[stationIndex]) {
        return;
      }
      $(".radio-action__box").hide();
      $(".artist").text('Назва треку невідома ;(');
      $(".track-name").text('');
    });
  };

  // change radio station by click on radio station's list
  this.changeRadioStation = function (){
    $('#radio-station-list').on('click', '.radio-station', function(e){
      e.preventDefault();
      var channelNum = Number(this.getAttribute("data-chanel"));
      if (!selectStation(channelNum)) {
        return;
      }

      playRadio();
      var date = new Date(new Date().getTime() + 364 * 24 * 60 * 60 * 1000);
      document.cookie = "radioChanel="+channelNum+"; path=/; expires=" + date.toUTCString();
    });
  };

  this.autoPlay = function (chanelId){
    chanelId = parseInt(chanelId);
    var $playList = $("#radio-station-list");
    var $existChanel = $playList.find('li[data-chanel=' + chanelId + ']');

    if($existChanel.length > 0){
      $existChanel.click();
      $('html, body').scrollTop($existChanel.offset().top - $playList.offset().top)
    } else {
      console.log("Error: radio channel not found");
    }
  };
}

