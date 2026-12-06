export type AtlasLink={label?:string;heading?:string;url?:string;target?:string;divider?:boolean;items?:AtlasLink[]}
export type AtlasChrome={crest:string;groups:AtlasLink[];utilities:AtlasLink[];approval:string;directory:{loc:string;title:string;group:string}[];footerLinks:Record<string,AtlasLink[]>;footerAbout:string;contact:Record<string,string>;credit:Record<string,string>;year:number;homeUrl?:string}
export function safeLink(url?:string){if(!url)return '#';try{const u=new URL(url,location.origin);return ['http:','https:','mailto:','tel:'].includes(u.protocol)?url:'#'}catch{return '#'}}
