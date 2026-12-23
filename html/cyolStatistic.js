function isInIframe() {
	try {
		return window.self !== window.top;
	} catch (e) {
		return true;
	}
}

function hideShowsIfInIframe() {
	if (!isInIframe()) return;
	var els = document.querySelectorAll('.shows');
	for (var i = 0; i < els.length; i++) {
		els[i].style.display = 'none';
	}
}

if(window.location.hostname == 'h5.cyol.com') {
	var _czc = _czc || [];
	(function () {
	 var um = document.createElement("script");
	 um.src = "https://v1.cnzz.com/z.js?id=1281435178&async=1";
	 var s = document.getElementsByTagName("script")[0];
	 s.parentNode.insertBefore(um, s);
	})();
}

if (typeof document !== 'undefined' && isInIframe()) {
	var tryHideShows = function () {
		hideShowsIfInIframe();
		setTimeout(hideShowsIfInIframe, 500);
		setTimeout(hideShowsIfInIframe, 2000);
	};
	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', tryHideShows);
	} else {
		tryHideShows();
	}
}

function cyolStatistic (param) {
	hideShowsIfInIframe();
	let u = navigator.userAgent;
	let date = Date.now()

	window['jsonp_'+ date] = function (data) {
		setTimeout(() => {
			delete window['jsonp_'+ date];
		}, 0);
	}
	
	if(localStorage.cyolCookie_id) {
		let oldDate = localStorage.cyolCookie_id.slice(-13)
		if (oldDate*1 + 365 * 24 * 60 * 60 * 1000 < date) {
			localStorage.cyolCookie_id = u + Date.now()
		}
	} else {
		localStorage.cyolCookie_id = u + Date.now()
	}
	
	let type = param.type || 'event'
	let id = param.id || null
	let title = param.title || null
	let fid = param.fid || null
	let cat = param.cat || null
	let channel = param.channel || decodeURIComponent((new RegExp('[?|&]' + "channel" + '=' + '([^&;]+?)(&|#|;|$)').exec(location.href) || [, ""])[1].replace(/\+/g, '%20')) || null
	let app = u.includes('CYOLAPP') ? 1 : 0
	console.log(app);
	var url = `https://appstat.cyol.com/act.php?type=${type}${ id ? '&id='+id : ''}${ channel ? '&channel='+channel : ''}&ua=${u}&cookie_id=${localStorage.cyolCookie_id}&fid=${fid}&cat=${cat}&title=${title}&app=${app}`; 
	
	var script = document.createElement('script');
	 script.src = url + '&callback=' + 'jsonp_'+ date;
	 document.body.appendChild(script);
}

 // cyolStatistic({type: 'event',id: 'xrjh',title:"",cat: "", fid: ""});
