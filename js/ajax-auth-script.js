jQuery(document).ready(function ($) {
	// Display form from link inside a popup
	$(document).on('click', '#pop_login, #pop_signup', function (e) {
		var formToFadeOut = $('form#register');
		var formtoFadeIn = $('form#login');
		if ($(this).attr('id') == 'pop_signup') {
			formToFadeOut = $('form#login');
			formtoFadeIn = $('form#register');
		}
		formToFadeOut.fadeOut(500, function () {
			formtoFadeIn.fadeIn();
		})
		return false;
	});
	// Close popup
	$(document).on('click', '.login_overlay, .close', function () {
		$('form#login, form#register').fadeOut(500, function () {
			$('.login_overlay').remove();
		});
		return false;
	});

	// Show the login/signup popup on click
	$('#show_login, #show_signup').on('click', function (e) {
		$('body').prepend('<div class="login_overlay"></div>');
		if ($(this).attr('id') == 'show_login')
			$('form#login').fadeIn(500);
		else
			$('form#register').fadeIn(500);
		e.preventDefault();
	});

	// Shown when the request fails, e.g. an expired nonce (-1) or a server error
	function showRequestError(ctrl) {
		$('p.status', ctrl).text(ajax_auth_object.errormessage);
	}

	// Perform AJAX register on form submit
	$('form#register').on('submit', function (e) {
		if (!$(this).valid()) return false;
		var ctrl = $(this);
		$('p.status', this).show().text(ajax_auth_object.loadingmessage);
		$.ajax({
			type: 'POST',
			dataType: 'json',
			url: ajax_auth_object.ajaxurl,
			data: {
				'action': 'ajaxregister',
				'username': ctrl.find('[name="username"]').val(),
				'firstname': ctrl.find('[name="firstname"]').val(),
				'lastname': ctrl.find('[name="lastname"]').val(),
				'password': ctrl.find('[name="password"]').val(),
				'email': ctrl.find('[name="email"]').val(),
				'security': ctrl.find('[name="signonsecurity"]').val()
			},
			success: function (data) {
				$('p.status', ctrl).text(data.message);
				if (data.signedin == true) {
					document.location.href = ajax_auth_object.redirecturls;
				}
			},
			error: function () {
				showRequestError(ctrl);
			}
		});
		e.preventDefault();
	});

	// Perform AJAX login on form submit
	$('form#login').on('submit', function (e) {
		if (!$(this).valid()) return false;
		var ctrl = $(this);
		$('p.status', this).show().text(ajax_auth_object.loadingmessage);
		$.ajax({
			type: 'POST',
			dataType: 'json',
			url: ajax_auth_object.ajaxurl,
			data: {
				'action': 'ajaxlogin',
				'username': ctrl.find('[name="username"]').val(),
				'password': ctrl.find('[name="password"]').val(),
				'email': '',
				'security': ctrl.find('[name="security"]').val()
			},
			success: function (data) {
				$('p.status', ctrl).text(data.message);
				if (data.loggedin == true) {
					document.location.href = ajax_auth_object.redirecturl;
				}
			},
			error: function () {
				showRequestError(ctrl);
			}
		});
		e.preventDefault();
	});

	// Perform AJAX profile on form submit
	$('form#profile').on('submit', function (e) {
		if (!$(this).valid()) return false;
		var ctrl = $(this);
		$('p.status', this).show().text(ajax_auth_object.loadingmessage);
		$.ajax({
			type: 'POST',
			dataType: 'json',
			url: ajax_auth_object.ajaxurl,
			data: {
				'action': 'ajaxprofile',
				'firstname': ctrl.find('[name="firstname"]').val(),
				'lastname': ctrl.find('[name="lastname"]').val(),
				'password': ctrl.find('[name="password"]').val(),
				'email': ctrl.find('[name="email"]').val(),
				'security': ctrl.find('[name="signonsecurity"]').val()
			},
			success: function (data) {
				$('p.status', ctrl).text(data.message);
				if (data.update == true) {
					//document.location.href = ajax_auth_object.redirecturl;
				}
			},
			error: function () {
				showRequestError(ctrl);
			}
		});
		e.preventDefault();
	});

	// Client side form validation (each form on its own; a page can hold more than one)
	if (jQuery("#register").length) {
		jQuery("#register").validate({
			rules:{
				password2:{ equalTo:'#register [name="password"]' }
			}
		});
	}
	if (jQuery("#login").length) {
		jQuery("#login").validate();
	}
	if (jQuery("#profile").length) {
		jQuery("#profile").validate({
			rules:{
				password2:{ equalTo:'#profile [name="password"]' }
			}
		});
	}
});
