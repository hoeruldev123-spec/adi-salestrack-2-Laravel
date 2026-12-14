/**
 * Struktur diagram hasil konversi file draw.io laporan (laporan-4.2.1/diagram/*.drawio.xml).
 * Koordinat sama dengan draw.io; rute garis sudah dihitung saat konversi.
 */
export interface DiagramNode {
  id: string
  /** jenis bentuk */
  k: 'rect' | 'ellipse' | 'rhombus' | 'actor' | 'lifeline' | 'frame' | 'start' | 'end' | 'bar' | 'sep' | 'lane' | 'text'
  x: number
  y: number
  w: number
  h: number
  /** label */
  t?: string
  fs?: number
  b?: number
  al?: 'left' | 'right'
  va?: 'top' | 'bottom'
  r?: number
  d?: number
  nf?: number
  lp?: 'left'
  /** tinggi header (swimlane / lifeline) */
  hs?: number
  /** jenis partisipan lifeline */
  p?: 'actor' | 'boundary' | 'control' | 'entity' | 'box'
  fw?: number
  fh?: number
  sl?: number
}

export interface DiagramLabel {
  t: string
  x: number
  y: number
  align?: string
  va?: string
  fs?: number
}

export interface DiagramEdge {
  id: string
  pts: number[][]
  /** panah ujung: block | open | classic | diamondThin ... */
  ea?: string
  ef?: number
  sa?: string
  sf?: number
  d?: number
  l?: DiagramLabel[]
}

export interface Diagram {
  title: string
  vb: number[]
  nodes: DiagramNode[]
  edges: DiagramEdge[]
}
