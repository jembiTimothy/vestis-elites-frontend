<?php
/**
 * Vestis Elites indexed search frontend.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Return a compact, cached catalogue for instant browser-side suggestions.
 *
 * The visitor receives this small lookup list with the page, so typing does
 * not need to wait for a REST request before suggestions can appear.
 *
 * @return array
 */
if ( ! function_exists( 've_search_get_preloaded_catalogue' ) ) {
    function ve_search_get_preloaded_catalogue() {
        global $wpdb;

        $cache_key = 've_search_preloaded_catalogue_v1';
        $cached    = get_transient( $cache_key );

        if ( is_array( $cached ) ) {
            return $cached;
        }

        if ( ! function_exists( 've_search_engine_get_table' ) ) {
            return array();
        }

        $table = ve_search_engine_get_table();

        if ( is_wp_error( $table ) ) {
            return array();
        }

        $rows = $wpdb->get_results(
            "SELECT group_key, title, keywords, sku, url, image_url
            FROM {$table}
            WHERE status = 'published'
            AND visibility = 'public'
            ORDER BY group_key ASC, title ASC",
            ARRAY_A
        );

        if ( ! is_array( $rows ) ) {
            return array();
        }

        $catalogue = array();

        foreach ( $rows as $row ) {
            $catalogue[] = array(
                'group'     => sanitize_key( $row['group_key'] ?? '' ),
                'title'     => sanitize_text_field( $row['title'] ?? '' ),
                'keywords'  => sanitize_text_field( $row['keywords'] ?? '' ),
                'sku'       => sanitize_text_field( $row['sku'] ?? '' ),
                'url'       => esc_url_raw( $row['url'] ?? '' ),
                'image_url' => ! empty( $row['image_url'] )
                    ? esc_url_raw( $row['image_url'] )
                    : '',
            );
        }

        set_transient( $cache_key, $catalogue, 5 * MINUTE_IN_SECONDS );

        return $catalogue;
    }
}

if ( ! function_exists( 've_search_render_indexed_search' ) ) {
    function ve_search_render_indexed_search() {
        $query = isset( $_GET['ve_search_query'] ) ? sanitize_text_field( wp_unslash( $_GET['ve_search_query'] ) ) : '';
        $config = array(
            'endpoint' => esc_url_raw( rest_url( 've-search/v1/' ) ),
            'query'    => $query,
            'labels'   => ve_search_get_config()['groups'],
            'catalogue' => ve_search_get_preloaded_catalogue(),
        );
        ob_start();
        ?>
        <section class="ve-indexed-search" data-ve-search="<?php echo esc_attr( wp_json_encode( $config ) ); ?>">
            <form class="ve-indexed-search__form" role="search">
                <label class="screen-reader-text" for="ve-indexed-search-input">Search Vestis Elites</label>
                <div class="ve-indexed-search__field">
                    <span aria-hidden="true" class="ve-indexed-search__icon">⌕</span>
                    <input id="ve-indexed-search-input" class="ve-indexed-search__input" type="search" name="ve_search_query" value="<?php echo esc_attr( $query ); ?>" placeholder="Search products, services, journal..." autocomplete="off" minlength="1" maxlength="80">
                    <button class="ve-indexed-search__clear" type="button" aria-label="Clear search" hidden>×</button>
                    <button class="ve-indexed-search__submit" type="submit" aria-label="Search">⌕</button>
                </div>
                <div class="ve-indexed-search__suggestions" role="listbox" aria-label="Search suggestions" hidden></div>
            </form>
            <div class="ve-indexed-search__results" aria-live="polite">
                <?php if ( '' !== $query ) : ?><p class="ve-indexed-search__status">Searching the Vestis Elites index…</p><?php else : ?><p class="ve-indexed-search__hint">Start typing to see suggestions.</p><?php endif; ?>
            </div>
        </section>
        <style>
        .ve-indexed-search{width:100%;max-width:1120px;margin:0 auto;color:#171717}
        .ve-indexed-search__form{position:relative}
        .ve-indexed-search__field{display:flex;align-items:center;gap:14px;border:1px solid #d8d8d8;background:#fff;border-radius:5px;padding:0 16px;min-height:62px;box-shadow:0 5px 20px rgba(0,0,0,.04)}
        .ve-indexed-search__icon{font-size:28px;color:#333}
        .ve-indexed-search__input{flex:1;min-width:0;border:0!important;outline:0!important;box-shadow:none!important;background:transparent!important;font-size:18px!important;padding:14px 0!important;color:#171717!important}
        .ve-indexed-search__clear{border:0;background:transparent;font-size:26px;cursor:pointer;color:#666}
        .ve-indexed-search__submit{display:inline-flex;align-items:center;justify-content:center;width:42px;height:42px;flex:0 0 42px;border:0;border-radius:4px;background:#1f4d3a;color:#fff;font-size:27px;line-height:1;cursor:pointer}
        .ve-indexed-search__submit:hover,.ve-indexed-search__submit:focus{background:#173b2d}
        .ve-indexed-search__submit:focus-visible{outline:2px solid #1f4d3a;outline-offset:3px}
        .ve-indexed-search__suggestions{position:absolute;z-index:30;top:calc(100% + 8px);left:0;right:0;background:#fff;border:1px solid #e4e4e4;box-shadow:0 12px 32px rgba(0,0,0,.12);border-radius:5px;max-height:65vh;overflow:auto}
        .ve-indexed-search__suggestion-group{padding:12px 16px 5px;font-size:11px;letter-spacing:2px;font-weight:700;color:#1f4d3a;text-transform:uppercase}
        .ve-indexed-search__suggestion{display:flex;align-items:center;gap:12px;padding:10px 16px;color:#171717;text-decoration:none}
        .ve-indexed-search__suggestion:hover,.ve-indexed-search__suggestion:focus{background:#f6f7f6}
        .ve-indexed-search__suggestion img{width:42px;height:48px;object-fit:cover}
        .ve-indexed-search__results{margin-top:28px}
        .ve-indexed-search__group{margin:0 0 30px}
        .ve-indexed-search__group-title{font-size:13px;letter-spacing:2px;text-transform:uppercase;color:#1f4d3a;border-bottom:1px solid #e5e5e5;padding:0 0 12px;margin:0 0 14px}
        .ve-indexed-search__item{display:flex;gap:16px;align-items:flex-start;padding:12px 4px;color:inherit;text-decoration:none}
        .ve-indexed-search__item:hover .ve-indexed-search__item-title{text-decoration:underline}
        .ve-indexed-search__item img{width:76px;height:88px;object-fit:cover;background:#f4f4f4}
        .ve-indexed-search__item-title{font-size:16px;font-weight:600;color:#171717}
        .ve-indexed-search__description{font-size:13px;line-height:1.5;color:#666;margin-top:5px}
        .ve-indexed-search__meta{font-size:13px;color:#1f4d3a;margin-top:5px}
        .ve-indexed-search__status,.ve-indexed-search__hint{color:#666;padding:12px 0}
        .ve-indexed-search__pagination{display:flex;gap:12px;align-items:center;margin:20px 0}
        .ve-indexed-search__pagination button{border:1px solid #222;background:#fff;padding:10px 16px;cursor:pointer}
        .ve-indexed-search__pagination button:disabled{opacity:.4;cursor:not-allowed}
        @media(max-width:600px){.ve-indexed-search__field{min-height:56px}.ve-indexed-search__input{font-size:16px!important}.ve-indexed-search__item img{width:62px;height:74px}}
        </style>
        <script>
        (function(){
            const script=document.currentScript;
            const root=script && script.previousElementSibling && script.previousElementSibling.previousElementSibling;
            if(!root || !root.classList.contains('ve-indexed-search')) return;
            let cfg={}; try{cfg=JSON.parse(root.getAttribute('data-ve-search')||'{}')}catch(e){}
            const form=root.querySelector('form'), input=root.querySelector('input'), clear=root.querySelector('.ve-indexed-search__clear'), suggestions=root.querySelector('.ve-indexed-search__suggestions'), results=root.querySelector('.ve-indexed-search__results');
            let timer=null, request=null, activePage=1, activeGroup='';
            const esc=s=>String(s??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c]));
            const endpoint=(name,params)=>cfg.endpoint+name+'?'+new URLSearchParams(params).toString();
            const renderLocalSuggestions=q=>{
                const term=q.toLocaleLowerCase();
                const words=term.split(/\s+/).filter(Boolean);
                const ranked=(cfg.catalogue||[]).map(item=>{
                    const title=String(item.title||'').toLocaleLowerCase();
                    const keywords=String(item.keywords||'').toLocaleLowerCase();
                    const sku=String(item.sku||'').toLocaleLowerCase();
                    let score=99;
                    if(title===term)score=0;
                    else if(title.startsWith(term))score=1;
                    else if(words.some(word=>title.split(/\s+/).some(token=>token.startsWith(word))))score=2;
                    else if(sku.startsWith(term))score=3;
                    else if(keywords.split(/[\s,]+/).some(token=>token.startsWith(term)))score=4;
                    else if(title.includes(term)||keywords.includes(term))score=5;
                    if(score===99)return null;
                    return {item,score};
                }).filter(Boolean).sort((a,b)=>a.score-b.score||a.item.title.localeCompare(b.item.title));
                const groups=[];
                const labels=cfg.labels||{};
                Object.keys(labels).forEach(key=>{
                    const items=ranked.filter(entry=>entry.item.group===key).slice(0,5).map(entry=>({
                        title:entry.item.title,url:entry.item.url,image_url:entry.item.image_url
                    }));
                    if(items.length)groups.push({key,label:labels[key],items});
                });
                renderSuggestions({groups});
            };
            const renderSuggestions=data=>{
                suggestions.innerHTML='';
                (data.groups||[]).forEach(group=>{
                    if(!group.items?.length)return;
                    const heading=document.createElement('div');heading.className='ve-indexed-search__suggestion-group';heading.textContent=group.label;suggestions.appendChild(heading);
                    group.items.forEach(item=>{
                        const a=document.createElement('a');a.className='ve-indexed-search__suggestion';a.href=item.url;
                        if(item.image_url){const img=document.createElement('img');img.src=item.image_url;img.alt='';a.appendChild(img)}
                        const span=document.createElement('span');span.textContent=item.title;a.appendChild(span);suggestions.appendChild(a);
                    });
                });
                const more=document.createElement('a');more.className='ve-indexed-search__suggestion';more.href=location.pathname+'?ve_search_query='+encodeURIComponent(input.value);more.textContent='See all results for “'+input.value+'”';suggestions.appendChild(more);
                suggestions.hidden=false;
            };
            const renderResults=data=>{
                results.innerHTML='';
                const summary=document.createElement('p');summary.className='ve-indexed-search__status';summary.textContent=data.total_results+' results for “'+data.query+'”';results.appendChild(summary);
                (data.groups||[]).forEach(group=>{
                    if(!group.items?.length)return;
                    const section=document.createElement('section');section.className='ve-indexed-search__group';
                    const title=document.createElement('h2');title.className='ve-indexed-search__group-title';title.textContent=group.label+' ('+group.total+')';section.appendChild(title);
                    group.items.forEach(item=>{
                        const a=document.createElement('a');a.className='ve-indexed-search__item';a.href=item.url;
                        if(item.image_url){const img=document.createElement('img');img.src=item.image_url;img.alt='';a.appendChild(img)}
                        const body=document.createElement('span');const name=document.createElement('span');name.className='ve-indexed-search__item-title';name.textContent=item.title;body.appendChild(name);
                        if(item.description){const desc=document.createElement('div');desc.className='ve-indexed-search__description';desc.textContent=item.description.slice(0,180);body.appendChild(desc)}
                        if(item.price){const price=document.createElement('div');price.className='ve-indexed-search__meta';price.textContent=(item.currency||'')+' '+item.price;body.appendChild(price)}
                        a.appendChild(body);section.appendChild(a);
                    });
                    if(group.total_pages>1){const nav=document.createElement('div');nav.className='ve-indexed-search__pagination';const prev=document.createElement('button');prev.type='button';prev.textContent='Previous';prev.disabled=group.page<=1;prev.addEventListener('click',()=>loadResults(group.page-1,group.key));const next=document.createElement('button');next.type='button';next.textContent='Next';next.disabled=group.page>=group.total_pages;next.addEventListener('click',()=>loadResults(group.page+1,group.key));const label=document.createElement('span');label.textContent='Page '+group.page+' of '+group.total_pages;nav.append(prev,label,next);section.appendChild(nav)}
                    results.appendChild(section);
                });
                if(!data.total_results){const empty=document.createElement('p');empty.className='ve-indexed-search__hint';empty.textContent='No matching results found. Try another search term.';results.appendChild(empty)}
            };
            async function fetchData(url){if(request)request.abort();request=new AbortController();const response=await fetch(url,{credentials:'same-origin',signal:request.signal,headers:{'X-Requested-With':'XMLHttpRequest','Accept':'application/json'}});const type=response.headers.get('content-type')||'';if(!type.includes('application/json')){const body=(await response.text()).slice(0,180);throw new Error('Search endpoint returned a non-JSON response ('+response.status+'). Please retry.')}const data=await response.json();if(!response.ok)throw new Error(data.message||'Search is temporarily unavailable.');return data}
            async function loadResults(page=1,group=''){const q=input.value.trim();if(q.length<1)return;activePage=page;activeGroup=group;results.innerHTML='<p class="ve-indexed-search__status">Searching…</p>';suggestions.hidden=true;try{const data=await fetchData(endpoint('results',{q,page,per_page:20,...(group?{group}:{})}));renderResults(data)}catch(e){if(e.name!=='AbortError')results.textContent=e.message}}
            input.addEventListener('input',()=>{clear.hidden=!input.value;clearTimeout(timer);const q=input.value.trim();if(q.length<1){suggestions.hidden=true;results.innerHTML='<p class="ve-indexed-search__hint">Start typing to see suggestions.</p>';return}renderLocalSuggestions(q)});
            input.addEventListener('focus',()=>{if(input.value.trim().length>=1)input.dispatchEvent(new Event('input'))});
            clear.addEventListener('click',()=>{input.value='';clear.hidden=true;suggestions.hidden=true;results.innerHTML='<p class="ve-indexed-search__hint">Start typing to see suggestions.</p>';input.focus()});
            form.addEventListener('submit',e=>{e.preventDefault();const q=input.value.trim();if(q.length>=1){const url=new URL(location.href);url.searchParams.set('ve_search_query',q);history.pushState({},'',url);loadResults(1,'')}});
            document.addEventListener('click',e=>{if(!root.contains(e.target))suggestions.hidden=true});
            if(cfg.query){loadResults(1,'')}
        })();
        </script>
        <?php
        return ob_get_clean();
    }
}
/**
 * Route Astra's native header search form into the existing Vestis Elites
 * indexed-search page. This keeps Astra's native icon, overlay and markup,
 * while handing the submitted term to the existing ve_search_query handler.
 */
if ( ! function_exists( 've_search_route_astra_search_form' ) ) {
    function ve_search_route_astra_search_form( $form ) {
        if ( ! is_string( $form ) || '' === trim( $form ) ) {
            return $form;
        }

        $search_url = home_url( '/search/' );

        $form = preg_replace_callback(
            '/<form\\b[^>]*>/i',
            function ( $matches ) use ( $search_url ) {
                $tag = preg_replace( '/\\saction\\s*=\\s*(["\\']).*?\\1/i', '', $matches[0] );
                $tag = rtrim( substr( $tag, 0, -1 ) );

                return $tag . ' action="' . esc_url( $search_url ) . '">';
            },
            $form,
            1
        );

        $form = preg_replace(
            '/(\\bname\\s*=\\s*)(["\\'])s\\2/i',
            '$1"ve_search_query"',
            $form,
            1
        );

        $form = preg_replace(
            '/\\bplaceholder\\s*=\\s*(["\\']).*?\\1/i',
            'placeholder="Search the website"',
            $form,
            1
        );

        return $form;
    }
}
add_filter( 'astra_get_search_form', 've_search_route_astra_search_form', 20 );

add_shortcode( 've_indexed_search', 've_search_render_indexed_search' );
