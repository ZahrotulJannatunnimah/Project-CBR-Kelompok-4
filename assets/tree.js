/* tree.js — vertical decision tree, all branches visible, active path highlighted */
(function () {

    const C = {
        primary:       '#2563eb',
        activeLine:    '#2563eb',
        activeEdgeBg:  '#dbeafe',
        activeEdgeText:'#1d4ed8',
        normal:  '#16a34a', normalBg:  '#f0fdf4', normalBd:  '#bbf7d0',
        waspada: '#d97706', waspadaBg: '#fffbeb', waspadaBd: '#fde68a',
        bahaya:  '#dc2626', bahayaBg:  '#fef2f2', bahayaBd:  '#fecaca',
        nodeBorder: '#cbd5e1',
        dimLine:    '#e2e8f0',
        dimFill:    '#f8fafc',
        dimText:    '#d1d5db',
        edgeBg:     '#f1f5f9',
        edgeText:   '#94a3b8',
        startFill:  '#1e293b',
        attrText:   '#2563eb',
    };

    const BRANCHES = {
        'Goout':     ['1','2','3','4','5'],
        'Studytime': ['1','2','3','4'],
        'Pstatus':   ['T','A'],
        'Freetime':  ['1','2','3','4','5'],
        'Failures':  ['0','1','2','3'],
        'Sex':       ['F','M'],
        'Famrel':    ['1','2','3','4','5'],
        'Absences':  ['0','1'],
        'Address':   ['U','R'],
        'Romantic':  ['yes','no'],
    };

    function getBranches(attr) {
        const key = Object.keys(BRANCHES).find(k => k.toLowerCase() === attr.toLowerCase());
        return key ? BRANCHES[key] : [String(attr)];
    }

    function leafCol(label) {
        if (!label) return { fill:'#f8fafc', border:'#cbd5e1', text:'#374151' };
        const l = label.toLowerCase();
        if (l==='normal')  return { fill:C.normalBg,  border:C.normal,  text:C.normal  };
        if (l==='waspada') return { fill:C.waspadaBg, border:C.waspada, text:C.waspada };
        if (l==='bahaya')  return { fill:C.bahayaBg,  border:C.bahaya,  text:C.bahaya  };
        return { fill:'#f8fafc', border:'#cbd5e1', text:'#374151' };
    }

    const NW = 80, NH = 34, HGAP = 16, FONT = "Inter,sans-serif";
    const ATTR_H = 22;   // height for attribute label
    const V_PAD  = 24;   // vertical space between bottom of parent and attr label

    window.TreeViz = {
        init(_, activePath, resultLabel) {
            const el = document.getElementById('tree-wrap');
            if (!el) return;
            d3.select('#tree-wrap').selectAll('*').remove();

            if (!activePath || activePath.length === 0) {
                el.innerHTML = '<p style="text-align:center;padding:1.5rem;color:#9ca3af;font-size:.82rem">Belum ada data diproses.</p>';
                return;
            }

            // Pre-compute branch lists and active indices
            const levels = activePath.map((step, i) => {
                const branches = getBranches(step.node);
                const activeVal = String(step.value);
                const activeIdx = branches.findIndex(b => b.toLowerCase() === activeVal.toLowerCase());
                return { attr: step.node, branches, activeVal, activeIdx, isLast: i === activePath.length - 1 };
            });

            // Compute max row width
            function rowW(branches) { return branches.length * NW + (branches.length - 1) * HGAP; }
            const maxRowW = Math.max(...levels.map(l => rowW(l.branches)), NW);
            const SVG_W   = maxRowW + 100;
            const CX      = SVG_W / 2;

            // Estimate total height
            const LEVEL_H = V_PAD + ATTR_H + NH; // per level
            const totalH  = 30 + 44 + levels.length * LEVEL_H + V_PAD + NH + 8 + 40;

            const svg = d3.select('#tree-wrap').append('svg')
                .attr('width', SVG_W).attr('height', totalH)
                .style('display','block');

            const g = svg.append('g');

            let curY       = 24;
            let parentCX   = CX;
            let parentBotY = curY;

            // ── START node (circle) ──
            const startR = 20;
            g.append('circle')
                .attr('cx', CX).attr('cy', curY + startR)
                .attr('r', startR)
                .attr('fill', C.startFill);
            g.append('text')
                .attr('x', CX).attr('y', curY + startR + 1)
                .attr('text-anchor','middle').attr('dominant-baseline','middle')
                .attr('font-size', 10).attr('font-weight','700')
                .attr('font-family', FONT).attr('fill','#fff')
                .text('START');

            parentBotY = curY + startR * 2;
            parentCX   = CX;

            levels.forEach((lv) => {
                const branches  = lv.branches;
                const n         = branches.length;
                const totalRW   = rowW(branches);
                const rowStartX = CX - totalRW / 2;

                // x-center of each branch box
                const bxArr = branches.map((_, bi) => rowStartX + bi * (NW + HGAP) + NW / 2);

                // Attribute name label
                const attrY = parentBotY + V_PAD;
                g.append('text')
                    .attr('x', CX).attr('y', attrY + 1)
                    .attr('text-anchor','middle').attr('dominant-baseline','middle')
                    .attr('font-size', 11).attr('font-weight','600')
                    .attr('font-family', FONT).attr('fill', C.attrText)
                    .text(lv.attr);

                const boxTopY = attrY + ATTR_H;

                // Lines + boxes
                branches.forEach((val, bi) => {
                    const bx       = bxArr[bi];
                    const isActive = bi === lv.activeIdx;

                    // line from parent to box top
                    g.append('line')
                        .attr('x1', parentCX).attr('y1', parentBotY)
                        .attr('x2', bx).attr('y2', boxTopY)
                        .attr('stroke', isActive ? C.activeLine : C.dimLine)
                        .attr('stroke-width', isActive ? 2.2 : 1.2);

                    // box
                    g.append('rect')
                        .attr('x', bx - NW/2).attr('y', boxTopY)
                        .attr('width', NW).attr('height', NH)
                        .attr('rx', 7)
                        .attr('fill',   isActive ? C.activeEdgeBg : C.dimFill)
                        .attr('stroke', isActive ? C.primary : C.nodeBorder)
                        .attr('stroke-width', isActive ? 2 : 1);

                    // label
                    g.append('text')
                        .attr('x', bx).attr('y', boxTopY + NH/2 + 1)
                        .attr('text-anchor','middle').attr('dominant-baseline','middle')
                        .attr('font-size', 12).attr('font-weight', isActive ? '700' : '400')
                        .attr('font-family', FONT)
                        .attr('fill', isActive ? C.activeEdgeText : C.dimText)
                        .text(val);
                });

                parentCX   = lv.activeIdx >= 0 ? bxArr[lv.activeIdx] : CX;
                parentBotY = boxTopY + NH;
            });

            // ── Leaf ──
            const leafTopY = parentBotY + V_PAD;
            const lc = leafCol(resultLabel);
            const LW = 110, LH = 38;

            g.append('line')
                .attr('x1', parentCX).attr('y1', parentBotY)
                .attr('x2', CX).attr('y2', leafTopY)
                .attr('stroke', C.activeLine).attr('stroke-width', 2.2);

            g.append('rect')
                .attr('x', CX - LW/2).attr('y', leafTopY)
                .attr('width', LW).attr('height', LH)
                .attr('rx', LH/2)
                .attr('fill', lc.fill).attr('stroke', lc.border).attr('stroke-width', 2.5);

            g.append('text')
                .attr('x', CX).attr('y', leafTopY + LH/2 + 1)
                .attr('text-anchor','middle').attr('dominant-baseline','middle')
                .attr('font-size', 13).attr('font-weight','700')
                .attr('font-family', FONT).attr('fill', lc.text)
                .text(resultLabel || '?');

            // Adjust actual SVG height
            const actualH = leafTopY + LH + 32;
            svg.attr('height', actualH);
        }
    };
})();