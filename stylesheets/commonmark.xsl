<?xml version="1.0" encoding="UTF-8"?>
<xsl:stylesheet version="3.0"
    xmlns:xsl="http://www.w3.org/1999/XSL/Transform"
    xmlns:cm="http://commonmark.org/xml/1.0"
    exclude-result-prefixes="cm"
    expand-text="yes">

  <xsl:template match="cm:document">
    <div class="cm-document">
      <xsl:apply-templates/>
    </div>
  </xsl:template>

  <xsl:template match="cm:frontmatter"/>

  <xsl:template match="cm:heading[@level='1']">
    <h2><xsl:apply-templates/></h2>
  </xsl:template>

  <xsl:template match="cm:heading[@level='2']">
    <h2><xsl:apply-templates/></h2>
  </xsl:template>

  <xsl:template match="cm:heading[@level='3']">
    <h3><xsl:apply-templates/></h3>
  </xsl:template>

  <xsl:template match="cm:heading[@level='4']">
    <h4><xsl:apply-templates/></h4>
  </xsl:template>

  <xsl:template match="cm:heading[@level='5']">
    <h5><xsl:apply-templates/></h5>
  </xsl:template>

  <xsl:template match="cm:heading[@level='6']">
    <h6><xsl:apply-templates/></h6>
  </xsl:template>

  <xsl:template match="cm:paragraph">
    <p><xsl:apply-templates/></p>
  </xsl:template>

  <xsl:template match="cm:list[@type='bullet']">
    <ul><xsl:apply-templates/></ul>
  </xsl:template>

  <xsl:template match="cm:list[@type='ordered']">
    <ol><xsl:apply-templates/></ol>
  </xsl:template>

  <xsl:template match="cm:item">
    <li><xsl:apply-templates/></li>
  </xsl:template>

  <xsl:template match="cm:taskitem">
    <li class="task-item" data-completed="{@completed}"><xsl:apply-templates/></li>
  </xsl:template>

  <xsl:template match="cm:code_block">
    <pre class="code-block" data-lang="{@info}"><code><xsl:value-of select="."/></code></pre>
  </xsl:template>

  <xsl:template match="cm:block_quote">
    <blockquote><xsl:apply-templates/></blockquote>
  </xsl:template>

  <xsl:template match="cm:thematic_break">
    <hr/>
  </xsl:template>

  <xsl:template match="cm:table">
    <table>
      <xsl:apply-templates select="cm:table_header"/>
      <tbody>
        <xsl:apply-templates select="cm:table_row"/>
      </tbody>
    </table>
  </xsl:template>

  <xsl:template match="cm:table_header">
    <thead>
      <tr>
        <xsl:for-each select="cm:table_cell">
          <th><xsl:apply-templates/></th>
        </xsl:for-each>
      </tr>
    </thead>
  </xsl:template>

  <xsl:template match="cm:table_row">
    <tr>
      <xsl:for-each select="cm:table_cell">
        <td><xsl:apply-templates/></td>
      </xsl:for-each>
    </tr>
  </xsl:template>

  <xsl:template match="cm:strong">
    <strong><xsl:apply-templates/></strong>
  </xsl:template>

  <xsl:template match="cm:emph">
    <em><xsl:apply-templates/></em>
  </xsl:template>

  <xsl:template match="cm:strikethrough">
    <del><xsl:apply-templates/></del>
  </xsl:template>

  <xsl:template match="cm:code">
    <code><xsl:value-of select="."/></code>
  </xsl:template>

  <xsl:template match="cm:link">
    <a href="{@destination}"><xsl:apply-templates/></a>
  </xsl:template>

  <xsl:template match="cm:image">
    <img src="{@destination}" alt="{string(.)}"/>
  </xsl:template>

  <xsl:template match="cm:text">
    <xsl:value-of select="."/>
  </xsl:template>

  <xsl:template match="cm:softbreak">
    <xsl:text> </xsl:text>
  </xsl:template>

  <xsl:template match="cm:linebreak">
    <br/>
  </xsl:template>
</xsl:stylesheet>
