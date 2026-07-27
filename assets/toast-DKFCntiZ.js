import{R as e,B as s,j as c}from"./index-D-xOUu23.js";import{C as i}from"./circle-alert-4hQev0Oz.js";import{c as o}from"./button-C8ovs-Ne.js";/**
 * @license lucide-react v0.468.0 - ISC
 *
 * This source code is licensed under the ISC license.
 * See the LICENSE file in the root directory of this source tree.
 */const h=o("Info",[["circle",{cx:"12",cy:"12",r:"10",key:"1mglay"}],["path",{d:"M12 16v-4",key:"1dtifu"}],["path",{d:"M12 8h.01",key:"e9boi3"}]]),f=()=>{const u=e.useCallback((a,r)=>{s.success(a,{duration:r==null?void 0:r.duration})},[]),l=e.useCallback((a,r)=>{s.error(a,{duration:r==null?void 0:r.duration})},[]),t=e.useCallback((a,r)=>{s(a,{icon:c.jsx(h,{className:"h-4 w-4 text-blue-500"}),duration:r==null?void 0:r.duration})},[]),m=e.useCallback((a,r)=>{s(a,{icon:c.jsx(i,{className:"h-4 w-4 text-yellow-500"}),duration:r==null?void 0:r.duration})},[]),d=e.useCallback((a,r)=>s.promise(a,r),[]),n=e.useCallback(a=>{s.dismiss(a)},[]);return{success:u,error:l,info:t,warning:m,promise:d,dismiss:n}};export{f as u};
