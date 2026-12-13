/**
 * Fake OpenAI-compatible translation service for local tests. No real API, no cost.
 * POST /v1/chat/completions  answers like a chat model, "translating" by tagging every text run: [EN] text
 * POST /control {"mode":"429","count":2,"match":"text","ms":0}  misbehave for the next `count` calls (-1 = until changed)
 * GET  /log     requests received so far      POST /reset  clear log and mode
 * Modes: ok, 429, 500, 401, quota, html, length, drop, dup, empty, script, slow
 */
const http = require( 'http' );
let ctl = { mode: 'ok', count: 0, match: '', ms: 0 };
let log = [];

function translate( text, lang ) {
	const tag = lang === 'ar' ? 'ترجمة ' : '[' + lang.toUpperCase() + '] ';
	return text.split( /(<x\d+\/>)/ ).map( ( p ) => /^<x\d+\/>$/.test( p ) || ! /\p{L}/u.test( p ) ? p : p.replace( /^(\s*)/, '$1' + tag ) ).join( '' );
}

http.createServer( ( req, res ) => {
	let raw = '';
	req.on( 'data', ( c ) => ( raw += c ) );
	req.on( 'end', async () => {
		const send = ( code, body, headers = {} ) => {
			res.writeHead( code, { 'Content-Type': 'application/json', ...headers } );
			res.end( typeof body === 'string' ? body : JSON.stringify( body ) );
		};
		if ( req.url === '/log' ) return send( 200, log );
		if ( req.url === '/reset' ) { log = []; ctl = { mode: 'ok', count: 0, match: '', ms: 0 }; return send( 200, { ok: true } ); }
		if ( req.url === '/control' ) { ctl = { mode: 'ok', count: -1, match: '', ms: 0, ...JSON.parse( raw ) }; return send( 200, ctl ); }
		if ( ! req.url.endsWith( '/chat/completions' ) ) return send( 404, { error: { message: 'not found' } } );

		const body = JSON.parse( raw );
		const system = body.messages[ 0 ].content;
		const lang = ( /into .*? \(([\w-]+)\)\./.exec( system ) || [] )[ 1 ] || 'xx';
		const items = JSON.parse( body.messages[ 1 ].content ).items;
		let mode = 'ok';
		if ( ctl.mode !== 'ok' && ctl.count !== 0 && ( ! ctl.match || raw.includes( ctl.match ) ) ) {
			mode = ctl.mode;
			if ( ctl.count > 0 ) ctl.count--;
		}
		log.push( { at: Date.now(), lang, mode, n: items.length, chars: items.reduce( ( a, i ) => a + i.text.length, 0 ), auth: req.headers.authorization ? 'yes' : 'no', headers: Object.keys( req.headers ), texts: items.map( ( i ) => i.text ) } );
		if ( ctl.ms && ( ctl.mode !== 'slow' || mode === 'slow' ) ) await new Promise( ( r ) => setTimeout( r, ctl.ms ) );

		if ( mode === '429' ) return send( 429, { error: { message: 'Rate limit reached, slow down.' } }, { 'Retry-After': '3' } );
		if ( mode === '500' ) return send( 500, { error: { message: 'Internal error' } } );
		if ( mode === '401' ) return send( 401, { error: { message: 'Incorrect API key provided: sk-test1234567890abcdef.' } } );
		if ( mode === 'quota' ) return send( 429, { error: { message: 'You exceeded your current quota, please check your plan and billing details.' } } );
		if ( mode === 'html' ) return send( 200, '<html><body>Bad gateway</body></html>' );

		let out = items.map( ( i ) => ( { id: i.id, text: translate( i.text, lang ) } ) );
		if ( mode === 'drop' ) out = out.map( ( o ) => ( { ...o, text: o.text.replace( /<x\d+\/>/, '' ) } ) );
		if ( mode === 'dup' ) out = out.map( ( o ) => ( { ...o, text: o.text + '<x1/>' } ) );
		if ( mode === 'empty' ) out = out.map( ( o ) => ( { ...o, text: '' } ) );
		if ( mode === 'script' ) out = out.map( ( o ) => ( { ...o, text: o.text + '<script>alert(1)</script><img src=x onerror=alert(2)>' } ) );
		let content = JSON.stringify( { translations: out } );
		if ( mode === 'length' ) content = content.slice( 0, content.length / 2 );
		send( 200, { id: 'mock', object: 'chat.completion', model: body.model, choices: [ { index: 0, finish_reason: mode === 'length' ? 'length' : 'stop', message: { role: 'assistant', content } } ] } );
	} );
} ).listen( 8096, () => console.log( 'mock llm on 8096' ) );
