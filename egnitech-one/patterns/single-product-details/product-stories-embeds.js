/**
 * YouTube and Instagram stories for the story viewer (product-stories.js), which drives them through
 * window.egnitechOneStoryEmbeds. Enqueued only on a product with such a story (inc/enqueue-assets.php);
 * nothing loads from YouTube or Instagram until the first story from there opens.
 *
 * YouTube: one player, from youtube-nocookie.com, reused for every YouTube story, starting muted.
 * The viewer reads its time for the ring and bars, and moves on when it ends. Where the browser will
 * not start it by itself (Safari, for one), YouTube says so and the ring offers Play. Pausing or
 * playing with YouTube's own buttons is passed on, so the ring follows.
 *
 * Instagram: Instagram's own embed code for the post's address, and its embed.js. No website can
 * play, pause or hear the end of an embedded post, so the viewer shows no ring or sound button for
 * one and never moves on by itself. Leaving the story removes the post, which stops it.
 *
 * A script that cannot load (a content blocker, no connection) makes its stories fail: the viewer
 * skips them.
 */
window.egnitechOneStoryEmbeds = ( () => {
	const YOUTUBE_API = 'https://www.youtube.com/iframe_api';
	const YOUTUBE_HOST = 'https://www.youtube-nocookie.com';
	const INSTAGRAM_SCRIPT = 'https://www.instagram.com/embed.js';
	const ENDED = 0;
	const PLAYING = 1;
	const PAUSED = 2;
	const BUFFERING = 3;
	const CUED = 5;

	// Each script once. A failed load stays failed: every later story from there is skipped too.
	const scripts = {};
	const load = ( src ) => {
		scripts[ src ] ||= new Promise( ( resolve, reject ) => {
			const script = document.createElement( 'script' );
			script.src = src;
			script.async = true;
			script.addEventListener( 'load', resolve );
			script.addEventListener( 'error', reject );
			document.head.append( script );
		} );
		return scripts[ src ];
	};

	// YouTube's script calls one global function when it is ready; another plugin may be waiting on it too.
	let youtubeApi = null;
	const youtubeReady = () => {
		youtubeApi ||= new Promise( ( resolve, reject ) => {
			if ( window.YT?.Player ) {
				resolve();
				return;
			}
			const before = window.onYouTubeIframeAPIReady;
			window.onYouTubeIframeAPIReady = () => {
				before?.();
				resolve();
			};
			load( YOUTUBE_API ).catch( reject );
		} );
		return youtubeApi;
	};

	let box = null; // The viewer's embed box.
	let on = {}; // The viewer's callbacks.
	let showing = null; // The story on show.
	let player = null;
	let playerReady = false;
	let cued = ''; // The video id the player holds.
	let want = 'play'; // What the viewer last asked of the video: tells YouTube's own buttons from ours.
	let youtubeSlot = null;
	let instagramSlot = null;

	// The player holds the YouTube story on show.
	const ours = () => playerReady && 'youtube' === showing?.type && cued === showing.id;

	// Loads the story's video with the viewer's sound, playing it at once if the viewer wants it playing.
	const cue = ( story ) => {
		if ( on.wantsSound() ) {
			player.unMute();
		} else {
			player.mute();
		}
		cued = story.id;
		if ( 'play' === want ) {
			player.loadVideoById( story.id );
		} else {
			player.cueVideoById( story.id );
		}
	};

	// A pause sent to the last video can arrive after the next one is asked for: only events about
	// the video on show count.
	const onState = ( { data } ) => {
		if ( ! ours() || ! String( player.getVideoUrl() ).includes( showing.id ) ) {
			return;
		}
		if ( PLAYING === data ) {
			if ( 'pause' === want ) {
				on.playedThere();
			}
			on.loaded();
		} else if ( PAUSED === data && 'play' === want ) {
			on.pausedThere();
		} else if ( ENDED === data ) {
			on.ended();
		}
	};

	const showYoutube = ( story ) => {
		youtubeReady().then( () => {
			if ( story !== showing ) {
				return;
			}
			if ( player ) {
				youtubeSlot.hidden = false;
				if ( playerReady ) {
					cue( story );
				}
				return;
			}
			youtubeSlot = document.createElement( 'div' );
			youtubeSlot.className = 'egnitech-story-viewer__youtube';
			const target = document.createElement( 'div' );
			youtubeSlot.append( target );
			box.append( youtubeSlot );
			player = new window.YT.Player( target, {
				host: YOUTUBE_HOST,
				width: '100%',
				height: '100%',
				playerVars: { playsinline: 1, rel: 0 },
				events: {
					onReady: () => {
						playerReady = true;
						if ( 'youtube' === showing?.type ) {
							cue( showing );
						}
					},
					onStateChange: onState,
					onError: () => 'youtube' === showing?.type && on.failed(),
					onAutoplayBlocked: () => 'youtube' === showing?.type && on.pausedThere(),
				},
			} );
		}, () => story === showing && on.failed() );
	};

	const showInstagram = ( story ) => {
		instagramSlot = document.createElement( 'div' );
		instagramSlot.className = 'egnitech-story-viewer__instagram';
		const post = document.createElement( 'blockquote' );
		post.className = 'instagram-media';
		post.dataset.instgrmPermalink = story.permalink;
		post.dataset.instgrmVersion = '14';
		instagramSlot.append( post );
		box.append( instagramSlot );
		// embed.js turns the posts on the page into Instagram's frames as it loads; once loaded
		// (here, or by another plugin), a later post needs asking.
		( window.instgrm ? Promise.resolve() : load( INSTAGRAM_SCRIPT ) ).then( () => {
			if ( story === showing ) {
				window.instgrm.Embeds.process();
				on.loaded();
			}
		}, () => story === showing && on.failed() );
	};

	// Leaves the story on show for the next one (none: the viewer closed). Removes Instagram's post.
	// Pauses YouTube's video and hides the player, unless the next story is a YouTube one too:
	// loading that stops this video, while a pause sent now could arrive after it has started, as
	// if pressed on YouTube's own button.
	const leave = ( next ) => {
		showing = null;
		instagramSlot?.remove();
		instagramSlot = null;
		if ( 'youtube' === next?.type ) {
			return;
		}
		if ( youtubeSlot ) {
			youtubeSlot.hidden = true;
		}
		if ( playerReady ) {
			player.pauseVideo();
		}
	};

	return {
		show: ( story, into, callbacks ) => {
			leave( story );
			box = into;
			on = callbacks;
			showing = story;
			want = 'play';
			if ( 'youtube' === story.type ) {
				showYoutube( story );
			} else {
				showInstagram( story );
			}
		},
		stop: () => leave( null ),
		// Only a change is sent, so a seek on YouTube's own bar is never interrupted. A video still
		// loading counts as playing: it will start by itself.
		play: () => {
			want = 'play';
			if ( ours() && ! [ PLAYING, BUFFERING ].includes( player.getPlayerState() ) ) {
				player.playVideo();
			}
		},
		pause: () => {
			want = 'pause';
			if ( ours() && ! [ PAUSED, ENDED, CUED ].includes( player.getPlayerState() ) ) {
				player.pauseVideo();
			}
		},
		mute: ( muted ) => {
			if ( ! playerReady ) {
				return;
			}
			if ( muted ) {
				player.mute();
			} else {
				player.unMute();
			}
		},
		// Muted until the player says otherwise, as it starts.
		muted: () => ! playerReady || player.isMuted(),
		time: () => ( ours() ? player.getCurrentTime() : 0 ),
		duration: () => ( ours() ? player.getDuration() : 0 ),
		ended: () => ours() && ENDED === player.getPlayerState(),
		restart: () => ours() && player.seekTo( 0, true ),
	};
} )();
